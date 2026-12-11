<?php

namespace Hgabka\SettingsBundle\Model;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

use function array_merge;

abstract class AbstractChoiceSettingType extends AbstractSettingType
{
    protected ?string $choiceLoaderClass = null;

    /** @var null|array<string, mixed> */
    protected ?array $choices = null;

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormTypeOptions(): array
    {
        $options = [];
        if (!empty($this->choiceLoaderClass)) {
            $options['choice_loader'] = new $this->choiceLoaderClass();
        } elseif (!empty($this->choices)) {
            $options['choices'] = $this->choices;
        }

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
