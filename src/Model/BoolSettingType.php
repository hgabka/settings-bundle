<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

/**
 * Class BoolSettingType.
 */
class BoolSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'bool';
    }

    public function getPriority(): ?int
    {
        return 3;
    }

    public function getFormType(): string
    {
        return CheckboxType::class;
    }

    public function transformValue(mixed $value): bool
    {
        return (bool) $value;
    }

    public function reverseTransformValue(mixed $value): bool
    {
        return (bool) $value;
    }
}
