<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Validator\Constraints\Email;

/**
 * Class EmailSettingType.
 */
class EmailSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'email';
    }

    public function getPriority(): int
    {
        return 2;
    }

    public function getFormType(): string
    {
        return EmailType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return [
            'constraints' => [
                new Email(),
            ],
            'attr' => [
                'class' => 'form-control',
            ],
        ];
    }
}
