<?php

namespace Hgabka\SettingsBundle\Import;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\SettingsBundle\Entity\NotFound;
use Hgabka\SettingsBundle\Entity\Redirect;
use InvalidArgumentException;

/**
 * Creates and updates redirects from the rows of a file. The first row names the columns: origin and target are
 * required, domain and permanent are optional, anything else is left alone.
 *
 * A redirect is the same one when the domain and the origin agree.
 */
final readonly class RedirectImporter
{
    private const int MAX_LENGTH = 255;

    /** column => the header cells that name it */
    private const array COLUMNS = [
        'domain' => ['domain', 'export.label_domain'],
        'origin' => ['origin', 'export.label_origin', 'forrás', 'source', 'quelle'],
        'target' => ['target', 'export.label_target', 'cél', 'ziel'],
        'permanent' => ['permanent', 'export.label_permanent', 'állandó', 'állandó?'],
    ];

    private const array YES = ['', '1', 'yes', 'true', 'igen', 'ja', '301'];

    private const array NO = ['0', 'no', 'false', 'nem', 'nein', '302'];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<list<string>> $rows      the header and the redirects
     * @param bool               $overwrite change the redirects that already exist; otherwise they are left as they are
     *
     * @throws InvalidArgumentException when there is no origin or target column; the message is a translation key
     * @throws ORMException
     */
    public function import(array $rows, bool $overwrite = false): RedirectImportResult
    {
        $columns = $this->columns(array_shift($rows) ?? []);
        $result = new RedirectImportResult();

        $existing = [];
        foreach ($this->entityManager->getRepository(Redirect::class)->findAll() as $redirect) {
            $existing[$this->key((string) $redirect->getDomain(), (string) $redirect->getOrigin())][] = $redirect;
        }

        $seen = [];
        $imported = [];
        foreach ($rows as $index => $row) {
            // the header is the first line
            $line = $index + 2;
            if ('' === trim(implode('', $row))) {
                continue;
            }

            $values = [];
            foreach ($columns as $column => $position) {
                $values[$column] = trim($row[$position] ?? '');
            }
            $domain = $values['domain'] ?? '';
            $origin = $values['origin'] ?? '';
            $target = $values['target'] ?? '';
            $permanent = mb_strtolower($values['permanent'] ?? '');

            $error = match (true) {
                '' === $origin => 'origin_missing',
                '' === $target => 'target_missing',
                max(mb_strlen($domain), mb_strlen($origin), mb_strlen($target)) > self::MAX_LENGTH => 'too_long',
                (bool) preg_match('/[\x00-\x1F\x7F]/', $domain . $origin . $target) => 'control_character',
                ltrim($origin, '/') === ltrim($target, '/') => 'same',
                !in_array($permanent, [...self::YES, ...self::NO], true) => 'permanent',
                isset($seen[$this->key($domain, $origin)]) => 'duplicate',
                default => null,
            };
            if (null !== $error) {
                $result->error($line, $error);

                continue;
            }

            $key = $this->key($domain, $origin);
            $seen[$key] = true;
            $permanent = in_array($permanent, self::YES, true);
            $imported[] = '/' . ltrim($origin, '/');

            if (!isset($existing[$key])) {
                $this->entityManager->persist(
                    new Redirect()->setDomain('' === $domain ? null : $domain)->setOrigin($origin)->setTarget($target)->setPermanent($permanent)
                );
                ++$result->created;

                continue;
            }

            $changed = false;
            foreach ($overwrite ? $existing[$key] : [] as $redirect) {
                if ($redirect->getTarget() === $target && (!isset($columns['permanent']) || $redirect->isPermanent() === $permanent)) {
                    continue;
                }
                $redirect->setTarget($target)->setAutomatic(false);
                if (isset($columns['permanent'])) {
                    $redirect->setPermanent($permanent);
                }
                $changed = true;
            }
            $changed ? ++$result->updated : ++$result->skipped;
        }

        $this->entityManager->flush();
        $this->forgetMissing($imported);

        return $result;
    }

    /**
     * @param list<string> $header
     *
     * @throws InvalidArgumentException
     *
     * @return array<string, int> column => its position
     */
    private function columns(array $header): array
    {
        $columns = [];
        foreach ($header as $position => $cell) {
            $name = mb_strtolower(trim($cell));
            foreach (self::COLUMNS as $column => $names) {
                if (in_array($name, $names, true)) {
                    $columns[$column] ??= $position;
                }
            }
        }
        if (!isset($columns['origin'], $columns['target'])) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.columns');
        }

        return $columns;
    }

    private function key(string $domain, string $origin): string
    {
        return mb_strtolower($domain) . ' ' . ltrim($origin, '/');
    }

    /**
     * The imported addresses are not missing any more.
     *
     * @param list<string> $paths
     */
    private function forgetMissing(array $paths): void
    {
        // the log of the missing addresses is optional, its table may not exist
        if ([] === $paths || $this->entityManager->getMetadataFactory()->isTransient(NotFound::class)) {
            return;
        }

        foreach (array_chunk($paths, 500) as $chunk) {
            $this->entityManager
                ->createQuery('DELETE FROM ' . NotFound::class . ' n WHERE n.path IN (:paths)')
                ->execute(['paths' => $chunk]);
        }
    }
}
