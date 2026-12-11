<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\TextType;

/**
 * Class StringSettingType.
 */
class StringSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'string';
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return TextType::class;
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
}
