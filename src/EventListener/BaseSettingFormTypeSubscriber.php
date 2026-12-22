<?php

namespace Hgabka\SettingsBundle\EventListener;

use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Exception\InvalidArgumentException;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Validator\Constraint;

/**
 * Class BaseSettingFormTypeSubscriber.
 */
abstract class BaseSettingFormTypeSubscriber implements EventSubscriberInterface
{
    /**
     * BaseSettingFormTypeSubscriber constructor.
     */
    public function __construct(protected SettingsManager $settingsManager)
    {
    }

    /**
     * @param array<string, mixed>                 $options
     * @param null|class-string<FormTypeInterface> $newType
     *
     * @throws InvalidArgumentException
     */
    protected function replaceChild(SettingFormTypeEvent $event, string $name, array $options, ?string $newType = null): void
    {
        $builder = $event->getFormBuilder();
        if (!empty($options) && $builder && $builder->has($name)) {
            $child = $builder->get($name);
            $builder->add($name, $newType ?: $child->getType()->getInnerType()::class, array_merge($child->getOptions(), $options));
        }
    }

    /**
     * @param array<string, mixed>                 $options
     * @param null|class-string<FormTypeInterface> $newType
     *
     * @throws InvalidArgumentException
     */
    protected function replaceChildren(SettingFormTypeEvent $event, array $options, ?string $newType = null): void
    {
        $builder = $event->getFormBuilder();
        if (!empty($options) && $builder) {
            foreach ($builder->all() as $name => $child) {
                $this->replaceChild($event, $name, $options, $newType);
            }
        }
    }

    /**
     * @param array<Constraint>|Constraint $constraints
     *
     * @throws InvalidArgumentException
     */
    protected function addConstraintsToChild(SettingFormTypeEvent $event, string $name, array|Constraint $constraints): void
    {
        $builder = $event->getFormBuilder();
        if ($builder && $builder->has($name)) {
            $child = $builder->get($name);
            $options = $child->getOptions();
            $this->settingsManager->addConstraints($options, $constraints);
            $builder->add($name, $child->getType()->getInnerType()::class, $options);
        }
    }

    /**
     * @param array<Constraint>|Constraint $constraints
     *
     * @throws InvalidArgumentException
     */
    protected function addConstraints(SettingFormTypeEvent $event, array|Constraint $constraints): void
    {
        $builder = $event->getFormBuilder();
        if ($builder) {
            foreach ($builder->all() as $name => $child) {
                $this->addConstraintsToChild($event, $name, $constraints);
            }
        }
    }
}
