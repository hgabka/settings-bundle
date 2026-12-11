<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\NumberType;

class NumberSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'number';
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return NumberType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return ['attr' => [
            'class' => 'form-control',
        ]];
    }

    public function transformValue(mixed $value): float
    {
        return (float) $value;
    }

    public function reverseTransformValue(mixed $value): float
    {
        return (float) $value;
    }
}
