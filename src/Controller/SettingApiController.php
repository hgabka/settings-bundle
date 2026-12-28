<?php

namespace Hgabka\SettingsBundle\Controller;

use DateTimeInterface;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Repository\RedirectRepository;
use Hgabka\SettingsBundle\Router\RedirectRouter;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RequestContext;

/**
 * Read-only JSON API of the redirects and of the public settings (for headless frontends).
 *
 * Opt-in: import "@HgabkaSettingsBundle/Resources/config/routing_api.yaml" with the prefix you want (e.g. /api/v1). Only
 * the settings named in hgabka_settings.api.public are given.
 */
#[AsController]
readonly class SettingApiController
{
    private const int CACHE_MAX_AGE = 300;

    public function __construct(
        private RedirectRepository $redirects,
        private SettingsManager $settings,
        private HgabkaUtils $utils,
        /** @var list<string> */
        private array $publicSettings = [],
    ) {
    }

    /**
     * Every redirect, e.g. for the redirects() of the configuration of a frontend. An origin ending with "/*" is a
     * whole folder: the rest of the address goes under the target.
     *
     * @throws InvalidArgumentException
     */
    #[Route('/redirects', name: 'hgabka_settings_api_redirects', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function redirects(Request $request): JsonResponse
    {
        $items = [];
        foreach ($this->redirects->findBy([], ['id' => 'ASC']) as $redirect) {
            $items[] = [
                'origin' => '/' . ltrim((string) $redirect->getOrigin(), '/'),
                'target' => $redirect->getTarget(),
                'permanent' => $redirect->isPermanent(),
                'domain' => $redirect->getDomain() ?: null,
            ];
        }

        return $this->respond($request, ['redirects' => $items]);
    }

    /**
     * Where an address goes, by the same rules as on the Symfony site. Query: "path" (starting with "/"), "host" (for
     * the redirects of a domain; by default the host of this request). An address without a redirect is a 404.
     *
     * @throws BadRequestHttpException
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     */
    #[Route('/redirects/resolve', name: 'hgabka_settings_api_resolve', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function resolve(Request $request): JsonResponse
    {
        $query = $request->query->all();
        $path = $query['path'] ?? null;
        if (!is_string($path) || !str_starts_with($path, '/')) {
            throw new BadRequestHttpException('The "path" parameter is an address starting with "/"');
        }
        $host = is_string($query['host'] ?? null) ? $query['host'] : $request->getHost();

        // a router of its own: the one of the application keeps its context
        $router = new RedirectRouter($this->redirects);
        $router->setContext(new RequestContext(host: $host));

        try {
            $match = $router->match($path);
        } catch (ResourceNotFoundException) {
            throw new NotFoundHttpException('No redirect for ' . $path);
        }

        $permanent = (bool) $match['permanent'];

        return $this->respond($request, ['path' => $path, 'target' => $match['path'], 'permanent' => $permanent, 'status' => $permanent ? 301 : 302]);
    }

    /**
     * The public settings in a language: {locale, settings: {name: value}}. Dates are ATOM strings.
     *
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     */
    #[Route('/settings/{locale}', name: 'hgabka_settings_api_settings', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function settings(Request $request, string $locale): JsonResponse
    {
        $this->assertLocale($request, $locale);

        $values = [] === $this->publicSettings ? [] : $this->settings->getValues($locale);
        $public = [];
        foreach ($this->publicSettings as $name) {
            if (array_key_exists($name, $values)) {
                $public[$name] = $this->normalize($values[$name]);
            }
        }

        return $this->respond($request, ['locale' => $locale, 'settings' => [] === $public ? (object) [] : $public]);
    }

    /** what has no plain form (e.g. an entity) is null */
    private function normalize(mixed $value): mixed
    {
        return match (true) {
            null === $value, is_scalar($value) => $value,
            is_array($value) => array_map($this->normalize(...), $value),
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            $value instanceof JsonSerializable => $value,
            $value instanceof Stringable => (string) $value,
            default => null,
        };
    }

    /**
     * @throws NotFoundHttpException
     */
    private function assertLocale(Request $request, string $locale): void
    {
        if (!in_array($locale, $this->utils->getAvailableLocales(), true)) {
            throw new NotFoundHttpException('Locale not enabled: ' . $locale);
        }

        $request->setLocale($locale);
    }

    /**
     * Same for everybody and never part of a session: cacheable, validated by the ETag.
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException
     */
    private function respond(Request $request, array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(self::CACHE_MAX_AGE);
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
