<?php

namespace Hgabka\SettingsBundle\EventListener;

use DateTimeImmutable;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Hgabka\SettingsBundle\Entity\NotFound;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Throwable;

use function strlen;

/**
 * Counts the addresses that ended in a 404, so that the editors can redirect them. It runs after the response
 * was sent, with plain SQL: no entity events, so it does not look like a content change (e.g. to the HTTP cache).
 */
readonly class NotFoundListener
{
    /** internal and admin addresses, files and the usual probes of robots */
    private const string IGNORED = '#^/(?:_|(?:[a-z]{2}/)?admin(?:/|$))|\.(?:php\d?|aspx?|cgi|env|ini|log|sql|bak|zip|gz|map|js|css|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|txt|xml|json|ya?ml)$|/wp-|/\.(?!well-known)#i';

    /**
     * @param list<string> $ignore further regular expressions
     */
    public function __construct(
        private EntityManagerInterface $em,
        private array $ignore = [],
        private int $maxEntries = 1000,
        private ?LoggerInterface $logger = null,
        private bool $onlyWithReferer = false,
        private ?string $ignoredUserAgents = null,
    ) {
    }

    public function __invoke(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        if (404 !== $event->getResponse()->getStatusCode() || !$request->isMethod('GET')) {
            return;
        }

        $path = rawurldecode($request->getPathInfo());
        if (!$this->isWorthKeeping($path)) {
            return;
        }

        $referer = strtok((string) $request->headers->get('referer'), '?#');
        if (($this->onlyWithReferer && false === $referer) || !$this->isWantedUserAgent((string) $request->headers->get('User-Agent'))) {
            return;
        }

        try {
            $this->count(mb_substr($request->getHost(), 0, 191), $path, false === $referer ? null : mb_substr($referer, 0, 500));
        } catch (Throwable $e) {
            // e.g. before the migration: a log must not break anything
            $this->logger?->warning('A missing page could not be logged.', ['exception' => $e]);
        }
    }

    public function isWorthKeeping(string $path): bool
    {
        if (strlen($path) > 255 || !mb_check_encoding($path, 'UTF-8')) {
            return false;
        }

        foreach ([self::IGNORED, ...$this->ignore] as $pattern) {
            if (1 === preg_match($pattern, $path)) {
                return false;
            }
        }

        return true;
    }

    private function isWantedUserAgent(string $userAgent): bool
    {
        if (null === $this->ignoredUserAgents) {
            return true;
        }

        return '' !== $userAgent && 1 !== preg_match($this->ignoredUserAgents, $userAgent);
    }

    /**
     * @throws Exception
     */
    private function count(string $domain, string $path, ?string $referer): void
    {
        $connection = $this->em->getConnection();
        $table = $this->em->getClassMetadata(NotFound::class)->getTableName();
        $now = new DateTimeImmutable();
        $types = ['now' => Types::DATETIME_IMMUTABLE];

        $known = $connection->executeStatement(
            "UPDATE $table SET hits = hits + 1, last_seen_at = :now, referer = COALESCE(:referer, referer) WHERE domain = :domain AND path = :path",
            ['now' => $now, 'referer' => $referer, 'domain' => $domain, 'path' => $path],
            $types,
        );
        if (0 < $known) {
            return;
        }

        // room for the new one: a robot trying random addresses must not fill the database
        if ((int) $connection->fetchOne("SELECT COUNT(*) FROM $table") >= $this->maxEntries) {
            $oldest = $connection->fetchOne("SELECT id FROM $table ORDER BY last_seen_at ASC, hits ASC LIMIT 1");
            $connection->delete($table, ['id' => $oldest]);
        }

        try {
            $connection->insert($table, [
                'domain' => $domain,
                'path' => $path,
                'hits' => 1,
                'referer' => $referer,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ], ['first_seen_at' => Types::DATETIME_IMMUTABLE, 'last_seen_at' => Types::DATETIME_IMMUTABLE]);
        } catch (UniqueConstraintViolationException) {
            // another request was faster
        }
    }
}
