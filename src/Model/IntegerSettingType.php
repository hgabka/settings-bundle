<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\IntegerType;

class IntegerSettingType extends AbstractSettingType
{
    /**
     * @return mixed|string
     */
    public function getId(): string
    {
        return 'integer';
    }

    /**
     * @return null|int
     */
    public function getPriority(): int
    {
        return 1;
    }

    /**
     * @return mixed|string
     */
    public function getFormType(): string
    {
        return IntegerType::class;
    }

    public function getFormTypeOptions(): array
    {
        return ['attr' => [
            'class' => 'form-control',
        ]];
    }

    /**
     * @return bool|mixed
     */
    public function transformValue(mixed $value): int
    {
        return (int) $value;
    }

    /**
     * @return bool|mixed
     */
    public function reverseTransformValue(mixed $value): int
    {
        return (int) $value;
    }
}
