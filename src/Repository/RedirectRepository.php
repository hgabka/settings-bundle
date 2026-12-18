<?php

namespace Hgabka\SettingsBundle\Repository;

use Doctrine\ORM\EntityRepository;
use Hgabka\SettingsBundle\Entity\Redirect;
use SortDirection;

/**
 * @extends EntityRepository<Redirect>
 */
class RedirectRepository extends EntityRepository
{
    /**
     * The redirects whose origin is this path (stored with or without the leading slash).
     *
     * @return list<Redirect>
     */
    public function findByPath(string $path): array
    {
        return $this->findBy(['origin' => [$path, ltrim($path, '/')]], ['id' => 'ASC']);
    }

    /**
     * The redirects of whole folders ("/old/*").
     *
     * @return list<Redirect>
     */
    public function findWildcards(): array
    {
        /** @var list<Redirect> $redirects */
        $redirects = $this->createQueryBuilder('r')
            ->where('r.origin LIKE :wildcard')
            ->setParameter('wildcard', '%/*')
            ->orderBy('r.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        return $redirects;
    }
}
