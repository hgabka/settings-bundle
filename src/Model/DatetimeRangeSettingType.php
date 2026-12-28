<?php

namespace Hgabka\SettingsBundle\Model;

use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DateTimeRangePickerType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class DatetimeRangeSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'datetimerange';
    }

    public function getPriority(): ?int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return DateTimeRangePickerType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        return [
            'field_options_start' => [
                'format' => DateFormats::pattern(true),
            ],
            'field_options_end' => [
                'format' => DateFormats::pattern(true),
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

    public function transformValue(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return serialize($value);
    }

    public function reverseTransformValue(mixed $value): mixed
    {
        if (empty($value)) {
            return $value;
        }

        return unserialize($value);
    }

    /**
     * @return null|DataTransformerInterface<mixed, mixed>
     */
    public function getFormTransformer(): ?DataTransformerInterface
    {
        return new CallbackTransformer(
            static function ($value) {
                if (empty($value)) {
                    return $value;
                }

                return [
                    'start' => $value['from'] ?? null,
                    'end' => $value['to'] ?? null,
                ];
            },
            static function ($value) {
                if (empty($value)) {
                    return null;
                }

                return [
                    'from' => $value['start'] ?? null,
                    'to' => $value['end'] ?? null,
                ];
            }
        );
    }
}
