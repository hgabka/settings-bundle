<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\IntegerType;

class IntegerSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'integer';
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return IntegerType::class;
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

    public function transformValue(mixed $value): int
    {
        return (int) $value;
    }

    public function reverseTransformValue(mixed $value): int
    {
        return (int) $value;
    }
}
