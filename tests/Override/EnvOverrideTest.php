<?php

namespace Hgabka\SettingsBundle\Tests\Override;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SettingsBundle\DependencyInjection\HgabkaSettingsExtension;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Event\SettingFormTypeEvent;
use Hgabka\SettingsBundle\EventListener\GeneralSettingFormTypeSubscriber;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Model\StringSettingType;
use Hgabka\UtilsBundle\Form\Type\StaticControlType;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;

/**
 * @coversNothing
 */
class EnvOverrideTest extends TestCase
{
    public function testTheOverrideWinsInEveryLocale(): void
    {
        $manager = $this->manager(['email' => 'env@example.com']);

        $this->assertTrue($manager->hasOverride('email'));
        $this->assertSame('env@example.com', $manager->get('email'));
        $this->assertSame('env@example.com', $manager->get('email', 'en'));
        $this->assertSame(['email' => 'env@example.com'], $manager->getValues());
        $this->assertSame('to: env@example.com', $manager->replaceSettings('to: [email]', '[', ']'));
    }

    public function testNullIsNoOverride(): void
    {
        $manager = $this->manager(['email' => null]);

        $this->assertFalse($manager->hasOverride('email'));
        $this->assertSame([], $manager->getOverrides());
        $this->assertSame('db@example.com', $manager->get('email'));
        $this->assertSame(['email' => 'db@example.com'], $manager->getValues());
    }

    public function testFalseAndZeroAreOverridesAndUnknownNamesAreServed(): void
    {
        $manager = $this->manager(['off' => false, 'none' => 0]);

        $this->assertFalse($manager->get('off', null, true));
        $this->assertSame(0, $manager->get('none', null, 5));
    }

    public function testTheValuesComeFromTheEnvironmentOfTheContainer(): void
    {
        $_ENV['HG_TEST_MAIL'] = 'env@example.com';
        $_ENV['HG_TEST_FLAG'] = '0';
        unset($_ENV['HG_TEST_UNSET']);

        try {
            $container = new ContainerBuilder();
            new HgabkaSettingsExtension()->load([['overrides' => [
                'mail' => '%env(default::HG_TEST_MAIL)%',
                'flag' => '%env(default::bool:HG_TEST_FLAG)%',
                'unset-one' => '%env(default::HG_TEST_UNSET)%',
                'unset-flag' => '%env(default::bool:HG_TEST_UNSET)%',
            ]]], $container);
            $overrides = $container->resolveEnvPlaceholders($container->getParameter('hg_settings.overrides'), true);

            $this->assertSame(['mail' => 'env@example.com', 'flag' => false, 'unset-one' => null, 'unset-flag' => null], $overrides);
        } finally {
            unset($_ENV['HG_TEST_MAIL'], $_ENV['HG_TEST_FLAG']);
        }
    }

    public function testTheFieldOfAnOverriddenSettingIsLockedAndHoldsNoData(): void
    {
        $manager = $this->manager(['email' => 'env@example.com']);
        $subscriber = new GeneralSettingFormTypeSubscriber($manager);
        $subscriber->setAuthChecker($this->createStub(AuthorizationCheckerInterface::class));

        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new StaticControlType($this->createStub(Environment::class))], []))
            ->getFormFactory()
        ;
        $setting = new Setting();
        $setting->setName('email');
        $setting->setType('string');
        $setting->setGeneralValue('db@example.com');
        $event = new SettingFormTypeEvent($setting, $factory->createBuilder(FormType::class));

        $subscriber->onFormAdd($event);

        $options = $event->getFormBuilder()->get('general_value')->getOptions();
        $this->assertTrue($options['disabled']);
        $this->assertNull($event->getFormBuilder()->get('general_value')->getData());
        $this->assertSame(['override' => 'env@example.com'], $options['template_vars']);
    }

    private function manager(array $overrides): SettingsManager
    {
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getCurrentLocale')->willReturnCallback(static fn (?string $locale = null): string => $locale ?? 'hu');
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);

        $cache = new ArrayAdapter();
        $item = $cache->getItem(SettingsManager::CACHE_KEY);
        $item->set(['email' => ['type' => 'string', 'value' => ['hu' => 'db@example.com', 'en' => 'db@example.com']]]);
        $cache->save($item);

        $manager = new SettingsManager($this->createStub(Registry::class), $utils, $cache, null, $overrides);
        $manager->addType(new StringSettingType(), 'string');

        return $manager;
    }
}
