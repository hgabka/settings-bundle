<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\DataTransformerInterface;

/**
 * Interface SettingTypeInterface.
 */
interface SettingTypeInterface
{
    public function getId(): string;

    public function getName(): string;

    public function getPriority(): ?int;

    public function getFormType(): string;

    public function getFormTypeOptions(): ?array;

    public function transformValue(mixed $value): mixed;

    public function reverseTransformValue(mixed $value): mixed;

    public function getHtml(mixed $value): mixed;

    public function isEditable(): bool;

    public function isVisible(): bool;

    public function getFormTransformer(): ?DataTransformerInterface;
}
