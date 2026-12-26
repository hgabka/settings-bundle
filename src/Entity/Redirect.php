<?php

namespace Hgabka\SettingsBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Hgabka\SettingsBundle\Repository\RedirectRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: RedirectRepository::class)]
#[ORM\Table(name: 'hg_settings_redirect')]
#[ORM\Index(name: 'idx_hg_settings_redirect_origin', columns: ['origin'])]
class Redirect
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'domain', type: 'string', nullable: true)]
    protected ?string $domain = null;

    #[ORM\Column(name: 'origin', type: 'string', nullable: true)]
    #[Assert\NotBlank]
    protected ?string $origin = null;

    #[ORM\Column(name: 'target', type: 'string', nullable: true)]
    #[Assert\NotBlank]
    protected ?string $target = null;

    #[ORM\Column(name: 'permanent', type: 'boolean', nullable: true)]
    protected ?bool $permanent = true;

    /** Created by the system (e.g. when the URL of a page changes): it may be changed or removed by it */
    #[ORM\Column(name: 'automatic', type: 'boolean', options: ['default' => false])]
    protected bool $automatic = false;

    public function __toString()
    {
        return 'Átirányítás';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function setDomain(?string $domain): self
    {
        $this->domain = $domain;

        return $this;
    }

    public function getOrigin(): ?string
    {
        return $this->origin;
    }

    public function setOrigin(?string $origin): self
    {
        $this->origin = $origin;

        return $this;
    }

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function setTarget(?string $target): self
    {
        $this->target = $target;

        return $this;
    }

    public function isPermanent(): bool
    {
        // a row that predates the column has NULL: it is as permanent as the default
        return $this->permanent ?? true;
    }

    public function setPermanent(bool $permanent): self
    {
        $this->permanent = $permanent;

        return $this;
    }

    public function isAutomatic(): bool
    {
        return $this->automatic;
    }

    public function setAutomatic(bool $automatic): self
    {
        $this->automatic = $automatic;

        return $this;
    }

    /** the export writes words: an empty cell could not be told apart from a missing value */
    public function getExportPermanent(): string
    {
        return $this->isPermanent() ? 'yes' : 'no';
    }

    public function getExportAutomatic(): string
    {
        return $this->automatic ? 'yes' : 'no';
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->getOrigin() === $this->getTarget()) {
            $context->buildViolation('errors.redirect.origin_same_as_target')
                    ->atPath('target')
                    ->addViolation();
        }
    }
}
