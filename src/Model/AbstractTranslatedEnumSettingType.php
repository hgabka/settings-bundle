<?php

namespace Hgabka\SettingsBundle\Model;

use Hgabka\UtilsBundle\Form\Type\TranslatedEnumType;

abstract class AbstractTranslatedEnumSettingType extends AbstractSettingType
{
    protected ?string $enumClass = null;

    public function getFormType(): string
    {
        return TranslatedEnumType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        $options = [
            'class' => $this->enumClass,
        ];

        if (!empty($choiceOptions = $this->getChoiceOptions())) {
            $options = array_merge($options, $choiceOptions);
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getChoiceOptions(): array
    {
        return [
            'placeholder' => '',
        ];
    }
}
