<?php

namespace Hgabka\SettingsBundle\Tests\Form;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\SettingsBundle\Form\SettingsType;
use Hgabka\SettingsBundle\Repository\SettingRepository;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Forms;

/**
 * @coversNothing
 */
class SettingsTypeTest extends TestCase
{
    public function testASettingHiddenByAListenerIsNotPartOfTheForm(): void
    {
        $repository = $this->createStub(SettingRepository::class);
        $repository->method('getSettingsOrdered')->willReturn([$this->setting(1), $this->setting(2)]);
        $registry = $this->createStub(Registry::class);
        $registry->method('getRepository')->willReturn($repository);
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(SettingFormTypeEvent::EVENT_FORM_ADD, static function (SettingFormTypeEvent $event): void {
            if (2 === $event->getSetting()->getId()) {
                $event->setFormBuilder(null);
                $event->stopPropagation();

                return;
            }
            $event->getFormBuilder()->add('general_value', TextType::class);
        });
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getCurrentLocale')->willReturn('hu');

        $type = new SettingsType($registry, $dispatcher, $utils);
        $builder = Forms::createFormFactoryBuilder()->getFormFactory()->createBuilder();
        $type->buildForm($builder, []);

        $this->assertTrue($builder->has('s-1'));
        $this->assertFalse($builder->has('s-2'), 'a hidden setting must not get an (empty) sub-form: saving it would wipe its value');
    }

    private function setting(int $id): Setting
    {
        $setting = new Setting();
        new ReflectionProperty(Setting::class, 'id')->setValue($setting, $id);

        return $setting->setType('text');
    }
}
