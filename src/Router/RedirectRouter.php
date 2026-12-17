<?php

namespace Hgabka\SettingsBundle\Router;

use Hgabka\SettingsBundle\Entity\Redirect;
use Hgabka\SettingsBundle\Repository\RedirectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\RedirectController as FrameworkRedirectController;
use Symfony\Component\Routing\Controller\RedirectController as RoutingRedirectController;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

use function strlen;

/**
 * The redirects of the admin. It comes before every other router, so it runs on every request: it asks the
 * database only for the requested path.
 *
 * A redirect of the domain of the request wins over one without a domain, an exact origin over a folder ("/old/*"),
 * a deeper folder over a higher one.
 */
class RedirectRouter implements RouterInterface
{
    private RequestContext $context;

    public function __construct(private readonly RedirectRepository $redirectRepository)
    {
        $this->context = new RequestContext();
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
    {
        throw new RouteNotFoundException('You cannot generate a url from a redirect');
    }

    /**
     * @throws ResourceNotFoundException
     *
     * @return array<string, mixed>
     */
    public function match(string $pathinfo): array
    {
        $path = rawurldecode($pathinfo);

        $redirect = $this->findExact($path);
        if (null !== $redirect) {
            return $this->result($redirect, (string) $redirect->getTarget());
        }

        [$redirect, $rest] = $this->findFolder($path);
        if (null !== $redirect) {
            return $this->result($redirect, rtrim((string) $redirect->getTarget(), '/') . '/' . $rest);
        }

        throw new ResourceNotFoundException(sprintf('No redirect for "%s"', $path));
    }

    /**
     * Every redirect, for the debugging tools only: the matching does not use it.
     */
    public function getRouteCollection(): RouteCollection
    {
        $collection = new RouteCollection();
        foreach ($this->redirectRepository->findAll() as $redirect) {
            $route = new Route(
                (string) $redirect->getOrigin(),
                ['_controller' => self::redirectController(), 'path' => $redirect->getTarget(), 'permanent' => $redirect->isPermanent()],
                [],
                ['utf8' => true],
                (string) $redirect->getDomain(),
            );
            $collection->add('_redirect_route_' . $redirect->getId(), $route);
        }

        return $collection;
    }

    public function getContext(): RequestContext
    {
        return $this->context;
    }

    public function setContext(RequestContext $context): void
    {
        $this->context = $context;
    }

    /**
     * The controller that redirects to a path: from symfony/routing 8.2 on the one of the routing component,
     * the framework bundle one is deprecated (and the only one before 8.2).
     */
    public static function redirectController(): string
    {
        return (class_exists(RoutingRedirectController::class) ? RoutingRedirectController::class : FrameworkRedirectController::class) . '::urlRedirectAction';
    }

    private function findExact(string $path): ?Redirect
    {
        $general = null;
        foreach ($this->redirectRepository->findByPath($path) as $redirect) {
            // the database may compare without regard to case, the address does not
            if ($this->withSlash((string) $redirect->getOrigin()) !== $path || $redirect->getTarget() === $path) {
                continue;
            }
            if ($this->isOfThisDomain($redirect)) {
                return $redirect;
            }
            if (!$redirect->getDomain()) {
                $general ??= $redirect;
            }
        }

        return $general;
    }

    /**
     * @return array{?Redirect, string} the redirect and the part of the path under its folder
     */
    private function findFolder(string $path): array
    {
        $best = null;
        $bestRank = [];
        $rest = '';
        foreach ($this->redirectRepository->findWildcards() as $redirect) {
            $folder = $this->withSlash(substr((string) $redirect->getOrigin(), 0, -1));
            $ofThisDomain = $this->isOfThisDomain($redirect);
            if (!str_starts_with($path, $folder) || (!$ofThisDomain && $redirect->getDomain())) {
                continue;
            }

            $rank = [(int) $ofThisDomain, strlen($folder)];
            if (null === $best || $rank > $bestRank) {
                [$best, $bestRank, $rest] = [$redirect, $rank, substr($path, strlen($folder))];
            }
        }

        return [$best, $rest];
    }

    private function isOfThisDomain(Redirect $redirect): bool
    {
        return $redirect->getDomain() && 0 === strcasecmp($redirect->getDomain(), $this->context->getHost());
    }

    private function withSlash(string $path): string
    {
        return '/' . ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    private function result(Redirect $redirect, string $target): array
    {
        return [
            '_controller' => self::redirectController(),
            'path' => $target,
            'permanent' => $redirect->isPermanent(),
            '_route' => '_redirect_route_' . $redirect->getId(),
        ];
    }
}
