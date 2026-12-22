<?php

namespace Hgabka\SettingsBundle\EventListener;

use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\UtilsBundle\Form\Type\StaticControlType;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

use const PHP_INT_MAX;

/**
 * Class GeneralSettingFormTypeSubscriber.
 */
class GeneralSettingFormTypeSubscriber extends BaseSettingFormTypeSubscriber
{
    protected ?AuthorizationCheckerInterface $authChecker = null;

    protected ?string $creatorRole = null;

    public function setAuthChecker(AuthorizationCheckerInterface $authorizationChecker): void
    {
        $this->authChecker = $authorizationChecker;
    }

    public function setCreatorRole(?string $creatorRole): void
    {
        $this->creatorRole = $creatorRole;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            SettingFormTypeEvent::EVENT_FORM_ADD => ['onFormAdd', PHP_INT_MAX],
        ];
    }

    /**
     * @throws InvalidArgumentException
     * @throws \Symfony\Component\Form\Exception\InvalidArgumentException
     * @throws RuntimeException
     */
    public function onFormAdd(SettingFormTypeEvent $event): void
    {
        $setting = $event->getSetting();
        $type = $this->settingsManager->getType($setting->getType());

        if (!$type->isVisible() || (!$setting->isVisible() && !$this->authChecker->isGranted($this->creatorRole))) {
            $event->setFormBuilder(null);
            $event->stopPropagation();

            return;
        }

        if ($this->settingsManager->hasOverride($setting->getName())) {
            $this->addLockedFields($event);

            return;
        }

        $formType = $type->getFormType();
        $options = $type->getFormTypeOptions();
        $oneForm = $event->getFormBuilder();

        if (!$setting->isEditable() || !$type->isEditable()) {
            $formType = StaticControlType::class;
            $options = ['attr' => [
                'class' => 'form-control',
            ],
            ];
        } else {
            if (!$setting->isRequired()) {
                $options['required'] = false;
                $this->settingsManager->removeConstraint($options, new NotBlank());
            } else {
                $options['required'] = true;
                $this->settingsManager->addConstraints($options, new NotBlank());
            }
        }

        if (!$setting->isCultureAware()) {
            $options['label'] = false;
            $options['data'] = $type->reverseTransformValue($setting->getGeneralValue());
            if (!$setting->isEditable() || !$type->isEditable()) {
                $options['html'] = $type->getHtml($options['data']);
            }

            $oneForm->add('general_value', $formType, $options);
            if (!empty($type->getFormTransformer())) {
                $oneForm->get('general_value')->addModelTransformer($type->getFormTransformer());
            }
        } else {
            foreach ($this->settingsManager->getLocales() as $culture) {
                $options['label'] = 'hg_settings.label.' . $culture;
                $options['data'] = $type->reverseTransformValue($setting->getValue($culture));
                if (!$setting->isEditable() || !$type->isEditable()) {
                    $options['html'] = $type->getHtml($options['data']);
                }

                $oneForm->add($culture, $formType, $options);
                if (!empty($type->getFormTransformer())) {
                    $oneForm->get($culture)->addModelTransformer($type->getFormTransformer());
                }
            }
        }
    }

    /**
     * A value given by the environment can only be looked at. The field holds no data: the value must not get into
     * the database (the controller skips these settings when saving).
     */
    private function addLockedFields(SettingFormTypeEvent $event): void
    {
        $setting = $event->getSetting();
        $options = [
            'attr' => ['class' => 'form-control'],
            'template' => '@HgabkaSettings/Form/env_locked.html.twig',
            'template_vars' => ['override' => $this->settingsManager->get($setting->getName())],
        ];

        if (!$setting->isCultureAware()) {
            $event->getFormBuilder()->add('general_value', StaticControlType::class, ['label' => false] + $options);

            return;
        }

        foreach ($this->settingsManager->getLocales() as $culture) {
            $event->getFormBuilder()->add($culture, StaticControlType::class, ['label' => 'hg_settings.label.' . $culture] + $options);
        }
    }
}
