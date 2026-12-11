<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\TextareaType;

class TextSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'text';
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return TextareaType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return ['attr' => [
            'class' => 'form-control',
            'rows' => 10,
        ]];
    }
}
