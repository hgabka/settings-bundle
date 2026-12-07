<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\DataTransformerInterface;

/**
 * Interface SettingTypeInterface.
 */
interface SettingTypeInterface
{
    /**
     * @return mixed
     */
    public function getId(): string;

    /**
     * @return mixed
     */
    public function getName(): string;

    /**
     * @return mixed
     */
    public function getPriority(): ?int;

    /**
     * @return mixed
     */
    public function getFormType(): string;

    /**
     * @return mixed
     */
    public function getFormTypeOptions(): ?array;

    public function transformValue(mixed $value): mixed;

    public function reverseTransformValue(mixed $value): mixed;

    public function getHtml(mixed $value): mixed;

    public function isEditable(): bool;

    public function isVisible(): bool;

    public function getFormTransformer(): ?DataTransformerInterface;
}
