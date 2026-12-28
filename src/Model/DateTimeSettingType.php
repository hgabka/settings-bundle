<?php

namespace Hgabka\SettingsBundle\Model;

use DateTime;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DateTimePickerType;

class DateTimeSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'datetime';
    }

    public function getPriority(): ?int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return DateTimePickerType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return ['format' => DateFormats::pattern(true)];
    }

    public function transformValue(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return $value->format('Y-m-d H:i');
    }

    public function reverseTransformValue(mixed $value): mixed
    {
        if (empty($value)) {
            return $value;
        }

        return DateTime::createFromFormat('Y-m-d H:i', $value);
    }
}
