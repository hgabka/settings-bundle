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

    /**
     * @return null|int
     */
    public function getPriority(): int
    {
        return 2;
    }

    public function getFormType(): string
    {
        return EmailType::class;
    }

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
