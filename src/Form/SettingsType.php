<?php

namespace Hgabka\SettingsBundle\Form;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Class SettingsType.
 */
class SettingsType extends AbstractType
{
    /**
     * @var Setting[]
     */
    private array $settings;

    /**
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function __construct(
        Registry $entityManager,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly HgabkaUtils $hgabkaUtils,
    ) {
        $this->settings = $entityManager->getRepository(Setting::class)->getSettingsOrdered($this->hgabkaUtils->getCurrentLocale());
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        foreach ($this->settings as $setting) {
            $event = new SettingFormTypeEvent($setting, $builder->create('s-' . $setting->getId(), FormType::class, ['label' => false]));
            $this->dispatcher->dispatch($event, SettingFormTypeEvent::EVENT_FORM_ADD);

            // a listener that hides the setting (it is not visible for the user) takes the builder away: such a
            // setting gets no sub-form at all, otherwise saving the form would wipe its value
            $oneForm = $event->getFormBuilder();
            if (null === $oneForm) {
                continue;
            }

            $builder->add($oneForm);
        }
    }

    public function getBlockPrefix(): string
    {
        return 'settings';
    }
}
