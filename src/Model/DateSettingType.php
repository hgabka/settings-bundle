<?php

namespace Hgabka\SettingsBundle\Model;

use DateTime;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DatePickerType;

class DateSettingType extends DateTimeSettingType
{
    public function getId(): string
    {
        return 'date';
    }

    public function getFormType(): string
    {
        return DatePickerType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return ['format' => DateFormats::pattern()];
    }

    public function transformValue(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return $value->format('Y-m-d');
    }

    public function reverseTransformValue(mixed $value): mixed
    {
        if (empty($value)) {
            return $value;
        }

        return DateTime::createFromFormat('Y-m-d', $value);
    }
}
