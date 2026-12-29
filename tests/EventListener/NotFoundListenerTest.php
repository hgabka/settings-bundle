<?php

namespace Hgabka\SettingsBundle\Tests\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\SettingsBundle\EventListener\NotFoundListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * @coversNothing
 */
class NotFoundListenerTest extends TestCase
{
    /**
     * @return iterable<array{string, bool}>
     */
    public static function paths(): iterable
    {
        yield ['/regi-oldal', true];
        yield ['/en/old-page', true];
        yield ['/administration-guide', true];
        yield ['/.well-known/security', true];
        yield ['/admin/x', false];
        yield ['/en/admin', false];
        yield ['/_profiler/1', false];
        yield ['/wp-login', false];
        yield ['/x.php', false];
        yield ['/.env', false];
        yield ['/build/app.css', false];
        yield ['/secret-area', false];
        yield ['/' . str_repeat('a', 300), false];
    }

    #[DataProvider('paths')]
    public function testOnlyPagesAreKept(string $path, bool $kept): void
    {
        $listener = new NotFoundListener($this->createStub(EntityManagerInterface::class), ['#^/secret#']);

        $this->assertSame($kept, $listener->isWorthKeeping($path));
    }

    /**
     * @return iterable<array{string, string, bool, bool}>
     */
    public static function requests(): iterable
    {
        yield 'browser' => ['Mozilla/5.0', '', false, true];
        yield 'search engine' => ['Googlebot/2.1', '', false, true];
        yield 'script' => ['curl/8.0', '', false, false];
        yield 'no user agent' => ['', '', false, false];
        yield 'no referer when required' => ['Mozilla/5.0', '', true, false];
        yield 'referer when required' => ['Mozilla/5.0', 'https://example.com/', true, true];
    }

    #[DataProvider('requests')]
    public function testRobotsAndGuessesAreLeftOut(string $userAgent, string $referer, bool $onlyWithReferer, bool $kept): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($kept ? $this->once() : $this->never())->method('getConnection')->willThrowException(new RuntimeException('enough'));
        $listener = new NotFoundListener($em, [], 1000, null, $onlyWithReferer, '/curl/i');

        $request = Request::create('/old', server: ['HTTP_USER_AGENT' => $userAgent, 'HTTP_REFERER' => $referer]);
        $listener(new TerminateEvent($this->createStub(HttpKernelInterface::class), $request, new Response('', 404)));
    }
}
