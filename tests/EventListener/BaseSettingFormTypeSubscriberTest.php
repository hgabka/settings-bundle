<?php

namespace Hgabka\SettingsBundle\Tests\EventListener;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\SettingsBundle\EventListener\BaseSettingFormTypeSubscriber;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validation;

/**
 * @coversNothing
 */
class BaseSettingFormTypeSubscriberTest extends TestCase
{
    public function testAChildIsReplacedByAnotherTypeKeepingItsOptions(): void
    {
        $event = $this->event();

        $this->subscriber()->replace($event, 'general_value', ['attr' => ['class' => 'x']], EmailType::class);

        $child = $event->getFormBuilder()->get('general_value');
        $this->assertInstanceOf(EmailType::class, $child->getType()->getInnerType());
        $this->assertSame('Value', $child->getOptions()['label']);
        $this->assertSame(['class' => 'x'], $child->getOptions()['attr']);
    }

    public function testEveryChildGetsTheNewOptions(): void
    {
        $event = $this->event();

        $this->subscriber()->replaceAll($event, ['required' => false]);

        foreach (['general_value', 'other'] as $name) {
            $this->assertFalse($event->getFormBuilder()->get($name)->getOptions()['required'], $name);
        }
    }

    public function testNothingChangesWithoutOptionsOrForAnUnknownChild(): void
    {
        $event = $this->event();

        $this->subscriber()->replace($event, 'general_value', [], EmailType::class);
        $this->subscriber()->replace($event, 'unknown', ['required' => false]);

        $this->assertInstanceOf(TextType::class, $event->getFormBuilder()->get('general_value')->getType()->getInnerType());
        $this->assertFalse($event->getFormBuilder()->has('unknown'));
    }

    public function testAConstraintIsAddedToTheNamedChild(): void
    {
        $event = $this->event();

        $this->subscriber()->constrain($event, 'other', new Email());

        $constraints = $event->getFormBuilder()->get('other')->getOptions()['constraints'];
        $this->assertInstanceOf(Email::class, $constraints[0]);
        $this->assertSame('Other', $event->getFormBuilder()->get('other')->getOptions()['label']);
    }

    public function testAConstraintIsAddedToEveryChild(): void
    {
        $event = $this->event();

        $this->subscriber()->constrainAll($event, [new Email()]);

        foreach (['general_value', 'other'] as $name) {
            $classes = array_map(static fn ($c) => $c::class, $event->getFormBuilder()->get($name)->getOptions()['constraints']);
            $this->assertContains(Email::class, $classes, $name);
        }
    }

    private function event(): SettingFormTypeEvent
    {
        $builder = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()))->getFormFactory()->createBuilder(FormType::class);
        $builder->add('general_value', TextType::class, ['label' => 'Value', 'constraints' => [new NotBlank()]]);
        $builder->add('other', TextType::class, ['label' => 'Other']);

        return new SettingFormTypeEvent(new Setting(), $builder);
    }

    private function subscriber(): object
    {
        $manager = new SettingsManager($this->createStub(Registry::class), $this->createStub(HgabkaUtils::class), new ArrayAdapter());

        return new class($manager) extends BaseSettingFormTypeSubscriber {
            public static function getSubscribedEvents(): array
            {
                return [];
            }

            public function replace(SettingFormTypeEvent $event, string $name, array $options, ?string $type = null): void
            {
                $this->replaceChild($event, $name, $options, $type);
            }

            public function replaceAll(SettingFormTypeEvent $event, array $options, ?string $type = null): void
            {
                $this->replaceChildren($event, $options, $type);
            }

            public function constrain(SettingFormTypeEvent $event, string $name, $constraints): void
            {
                $this->addConstraintsToChild($event, $name, $constraints);
            }

            public function constrainAll(SettingFormTypeEvent $event, $constraints): void
            {
                $this->addConstraints($event, $constraints);
            }
        };
    }
}
