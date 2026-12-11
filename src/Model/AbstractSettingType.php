<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\DataTransformerInterface;

/**
 * Class AbstractSettingType.
 */
abstract class AbstractSettingType implements SettingTypeInterface
{
    public function getName(): string
    {
        return 'hg_settings.types.' . $this->getId();
    }

    public function getPriority(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return [];
    }

    public function transformValue(mixed $value): mixed
    {
        return $value;
    }

    public function reverseTransformValue(mixed $value): mixed
    {
        return $value;
    }

    public function getHtml(mixed $value): mixed
    {
        return $value;
    }

    public function isEditable(): bool
    {
        return true;
    }

    public function isVisible(): bool
    {
        return true;
    }

    /**
     * @return null|DataTransformerInterface<mixed, mixed>
     */
    public function getFormTransformer(): ?DataTransformerInterface
    {
        return null;
    }
}
