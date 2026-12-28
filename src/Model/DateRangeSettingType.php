<?php

namespace Hgabka\SettingsBundle\Model;

use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DateRangePickerType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class DateRangeSettingType extends DatetimeRangeSettingType
{
    public function getId(): string
    {
        return 'daterange';
    }

    public function getPriority(): ?int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return DateRangePickerType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return [
            'field_options_start' => [
                'format' => DateFormats::pattern(),
            ],
            'field_options_end' => [
                'format' => DateFormats::pattern(),
            ],
            'error_bubbling' => false,
            'constraints' => [
                new Callback(
                    callback: static function (array $values, ExecutionContextInterface $context) {
                        if (empty($values['from']) || empty($values['to'])) {
                            return;
                        }

                        if ($values['from'] > $values['to']) {
                            $context
                                ->buildViolation('A kezdődátum nem lehet későbbi a végdátumnál')
                                ->atPath('[general_value]')
                                ->addViolation()
                            ;
                        }
                    },
                ),
            ],
        ];
    }
}
