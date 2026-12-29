<?php

namespace Hgabka\SettingsBundle\Tests\Controller;

use DateTime;
use Hgabka\SettingsBundle\Controller\SettingApiController;
use Hgabka\SettingsBundle\Entity\Redirect;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Repository\RedirectRepository;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @coversNothing
 */
class SettingApiControllerTest extends TestCase
{
    public function testOnlyThePublicSettingsAreGiven(): void
    {
        $data = $this->data($this->controller(['phone', 'opening', 'missing'])->settings(Request::create('/'), 'hu'));

        $this->assertSame(['phone' => '+36 1', 'opening' => '2026-01-02T00:00:00+00:00'], $data['settings']);
    }

    public function testWithoutAListNothingIsPublic(): void
    {
        $this->assertSame([], $this->data($this->controller([])->settings(Request::create('/'), 'hu'))['settings']);
    }

    public function testADisabledLocaleIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller([])->settings(Request::create('/'), 'de');
    }

    public function testAnAddressIsResolved(): void
    {
        $data = $this->data($this->controller([])->resolve(Request::create('/?path=/old')));

        $this->assertSame(['path' => '/old', 'target' => '/new', 'permanent' => true, 'status' => 301], $data);
    }

    public function testAnAddressWithoutARedirectIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller([])->resolve(Request::create('/?path=/other'));
    }

    /**
     * @param list<string> $public
     */
    private function controller(array $public): SettingApiController
    {
        $redirect = new Redirect()->setOrigin('/old')->setTarget('/new')->setPermanent(true);
        $repository = $this->createStub(RedirectRepository::class);
        $repository->method('findByPath')->willReturnCallback(static fn (string $path): array => '/old' === $path ? [$redirect] : []);
        $repository->method('findWildcards')->willReturn([]);

        $manager = $this->createStub(SettingsManager::class);
        $manager->method('getValues')->willReturn(['phone' => '+36 1', 'secret' => 'key', 'opening' => new DateTime('2026-01-02 00:00 UTC')]);

        return new SettingApiController($repository, $manager, $this->utils(), $public);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(object $response): array
    {
        return json_decode((string) $response->getContent(), true);
    }

    private function utils(): HgabkaUtils
    {
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);
        $utils->method('getDefaultLocale')->willReturn('hu');

        return $utils;
    }
}
