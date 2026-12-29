<?php

namespace Hgabka\SettingsBundle\Tests\Router;

use Hgabka\SettingsBundle\Entity\Redirect;
use Hgabka\SettingsBundle\Repository\RedirectRepository;
use Hgabka\SettingsBundle\Router\RedirectRouter;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RequestContext;

/**
 * @coversNothing
 */
class RedirectRouterTest extends TestCase
{
    public function testMatchesExactOrigin(): void
    {
        $match = $this->router([$this->redirect(1, '/old', '/new', true)])->match('/old');

        $this->assertSame(RedirectRouter::redirectController(), $match['_controller']);
        $this->assertSame('/new', $match['path']);
        $this->assertTrue($match['permanent']);
        $this->assertSame('_redirect_route_1', $match['_route']);
    }

    public function testOriginWithoutLeadingSlashAndEncodedPath(): void
    {
        $router = $this->router([$this->redirect(1, 'régi', '/új')]);

        $this->assertSame('/új', $router->match('/r%C3%A9gi')['path']);
    }

    public function testUnknownPathAndDifferentCaseAreNotFound(): void
    {
        $router = $this->router([$this->redirect(1, '/old', '/new')]);

        foreach (['/other', '/OLD'] as $path) {
            try {
                $router->match($path);
                $this->fail($path);
            } catch (ResourceNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testTheDomainOfTheRequestWins(): void
    {
        $redirects = [$this->redirect(1, '/old', '/general'), $this->redirect(2, '/old', '/special', false, 'Shop.test')];

        $this->assertSame('/special', $this->router($redirects, 'shop.test')->match('/old')['path']);
        $this->assertSame('/general', $this->router($redirects, 'other.test')->match('/old')['path']);
    }

    public function testRedirectOfAnotherDomainIsIgnored(): void
    {
        $this->expectException(ResourceNotFoundException::class);
        $this->router([$this->redirect(1, '/old', '/new', false, 'example.com')], 'shop.test')->match('/old');
    }

    public function testFolderRedirects(): void
    {
        $router = $this->router([
            $this->redirect(1, '/blog/*', '/news'),
            $this->redirect(2, '/blog/2025/*', '/archive/'),
            $this->redirect(3, '/blog/2025/best', '/best'),
        ]);

        $this->assertSame('/news/post-1', $router->match('/blog/post-1')['path']);
        $this->assertSame('/archive/post', $router->match('/blog/2025/post')['path']);
        $this->assertSame('/best', $router->match('/blog/2025/best')['path']);
    }

    public function testFolderMatchesOnlyAtTheBeginning(): void
    {
        $this->expectException(ResourceNotFoundException::class);
        $this->router([$this->redirect(1, '/blog/*', '/news')])->match('/en/blog/post');
    }

    public function testEveryRedirectIsListedForTheDebugTools(): void
    {
        $router = $this->router([$this->redirect(1, '/a', '/x'), $this->redirect(2, '/b', '/y', false, 'example.com')]);

        $this->assertCount(2, $router->getRouteCollection());
        $this->assertSame('example.com', $router->getRouteCollection()->get('_redirect_route_2')->getHost());
    }

    public function testUrlsCannotBeGenerated(): void
    {
        $this->expectException(RouteNotFoundException::class);
        $this->router([])->generate('anything');
    }

    private function redirect(int $id, string $origin, string $target, bool $permanent = false, ?string $domain = null): Redirect
    {
        $redirect = new Redirect()->setOrigin($origin)->setTarget($target)->setPermanent($permanent)->setDomain($domain);
        new ReflectionProperty(Redirect::class, 'id')->setValue($redirect, $id);

        return $redirect;
    }

    /**
     * @param list<Redirect> $redirects
     */
    private function router(array $redirects, string $host = 'localhost'): RedirectRouter
    {
        $repository = $this->createStub(RedirectRepository::class);
        $repository->method('findAll')->willReturn($redirects);
        $repository->method('findByPath')->willReturnCallback(static fn (string $path): array => array_values(array_filter(
            $redirects,
            // like a case insensitive collation
            static fn (Redirect $r): bool => 0 === strcasecmp(ltrim((string) $r->getOrigin(), '/'), ltrim($path, '/')),
        )));
        $repository->method('findWildcards')->willReturn(array_values(array_filter($redirects, static fn (Redirect $r): bool => str_ends_with((string) $r->getOrigin(), '/*'))));

        $router = new RedirectRouter($repository);
        $router->setContext(new RequestContext('', 'GET', $host));

        return $router;
    }
}
