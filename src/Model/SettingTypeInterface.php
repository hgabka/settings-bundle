<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Interface SettingTypeInterface.
 */
interface SettingTypeInterface
{
    public function getId(): string;

    public function getName(): string;

    public function getPriority(): ?int;

    /**
     * @return class-string<FormTypeInterface>
     */
    public function getFormType(): string;

    /**
     * @return null|array<string, mixed>
     */
    public function getFormTypeOptions(): ?array;

    public function transformValue(mixed $value): mixed;

    public function reverseTransformValue(mixed $value): mixed;

    public function getHtml(mixed $value): mixed;

    public function isEditable(): bool;

    public function isVisible(): bool;

    /**
     * @return null|DataTransformerInterface<mixed, mixed>
     */
    public function getFormTransformer(): ?DataTransformerInterface;
}
