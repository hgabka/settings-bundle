<?php

namespace Hgabka\SettingsBundle\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * An address that was asked for and does not exist. Written by NotFoundListener (with plain SQL).
 */
#[ORM\Entity]
#[ORM\Table(name: 'hg_settings_not_found')]
#[ORM\UniqueConstraint(name: 'uniq_hg_settings_not_found_address', columns: ['domain', 'path'])]
#[ORM\Index(name: 'idx_hg_settings_not_found_last_seen', columns: ['last_seen_at'])]
class NotFound
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'domain', type: 'string', length: 191)]
    protected string $domain = '';

    #[ORM\Column(name: 'path', type: 'string', length: 255)]
    protected string $path = '';

    #[ORM\Column(name: 'hits', type: 'integer')]
    protected int $hits = 1;

    /** The last page that linked here, without its query string */
    #[ORM\Column(name: 'referer', type: 'string', length: 500, nullable: true)]
    protected ?string $referer = null;

    #[ORM\Column(name: 'first_seen_at', type: 'datetime_immutable')]
    protected ?DateTimeImmutable $firstSeenAt = null;

    #[ORM\Column(name: 'last_seen_at', type: 'datetime_immutable')]
    protected ?DateTimeImmutable $lastSeenAt = null;

    public function __toString(): string
    {
        return $this->domain . $this->path;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function getReferer(): ?string
    {
        return $this->referer;
    }

    public function getFirstSeenAt(): ?DateTimeImmutable
    {
        return $this->firstSeenAt;
    }

    public function getLastSeenAt(): ?DateTimeImmutable
    {
        return $this->lastSeenAt;
    }
}
