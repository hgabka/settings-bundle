<?php

namespace Hgabka\SettingsBundle\Tests\Group;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Hgabka\SettingsBundle\Attribute\Setting as SettingAttribute;
use Hgabka\SettingsBundle\Attribute\SettingGroup;
use Hgabka\SettingsBundle\DependencyInjection\HgabkaSettingsExtension;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Group\SettingGroupMetadata;
use Hgabka\SettingsBundle\Group\SettingGroups;
use Hgabka\SettingsBundle\Group\SettingGroupSynchronizer;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Model\BoolSettingType;
use Hgabka\SettingsBundle\Model\IntegerSettingType;
use Hgabka\SettingsBundle\Model\StringSettingType;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

#[SettingGroup('seo')]
final class SeoSettings
{
    #[SettingAttribute]
    public string $defaultTitle = 'Home';

    #[SettingAttribute(default: 10)]
    public int $pageSize;

    #[SettingAttribute]
    public bool $indexed = true;

    #[SettingAttribute(type: StringSettingType::class, name: 'slogan', cultureAware: true)]
    public ?string $motto = null;

    public string $unmanaged = 'kept';
}

#[SettingGroup]
final class BrokenSettings
{
    #[SettingAttribute]
    public readonly string $title;
}

#[SettingGroup]
final class UntypedSettings
{
    #[SettingAttribute]
    public ?DateTimeImmutable $at = null;

    #[SettingAttribute]
    public array $list = [];
}

class SettingGroupTest extends TestCase
{
    private ArrayAdapter $cache;

    private function manager(array $values = [], array $overrides = []): SettingsManager
    {
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getCurrentLocale')->willReturnCallback(static fn (?string $locale = null): string => $locale ?? 'hu');
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);

        $this->cache = new ArrayAdapter();
        $this->store($values);

        $manager = new SettingsManager($this->createStub(Registry::class), $utils, $this->cache, null, $overrides);
        $manager->addType(new StringSettingType(), 'string');
        $manager->addType(new IntegerSettingType(), 'integer');
        $manager->addType(new BoolSettingType(), 'bool');

        return $manager;
    }

    private function store(array $values): void
    {
        $data = [];
        foreach ($values as $name => [$type, $value]) {
            $data[$name] = ['type' => $type, 'value' => \is_array($value) ? $value : ['hu' => $value, 'en' => $value]];
        }
        $item = $this->cache->getItem(SettingsManager::CACHE_KEY);
        $item->set($data);
        $this->cache->save($item);
    }

    public function testTheNamesAndTypesComeFromTheClass(): void
    {
        $properties = SettingGroupMetadata::read(SeoSettings::class);

        $this->assertSame(['seo_default_title', 'seo_page_size', 'seo_indexed', 'slogan'], array_column($properties, 'settingName'));
        $this->assertSame(['string', 'integer', 'bool', StringSettingType::class], array_column($properties, 'type'));
    }

    public function testAReadonlyPropertyIsRefused(): void
    {
        $this->expectException(LogicException::class);

        SettingGroupMetadata::read(BrokenSettings::class);
    }

    public function testATypeThatCanNotBeToldHasToBeGiven(): void
    {
        $this->expectExceptionMessage('UntypedSettings::$list');

        SettingGroupMetadata::read(UntypedSettings::class);
    }

    public function testWithoutSettingsTheDefaultsAreRead(): void
    {
        $settings = new SettingGroups($this->manager())->create(SeoSettings::class);

        $this->assertSame('Home', $settings->defaultTitle);
        $this->assertSame(10, $settings->pageSize);
        $this->assertTrue($settings->indexed);
        $this->assertNull($settings->motto);
        $this->assertSame('kept', $settings->unmanaged);
    }

    public function testTheStoredValuesWinAndOverridesWinOverThem(): void
    {
        $groups = new SettingGroups($this->manager([
            'seo_default_title' => ['string', ''],
            'seo_page_size' => ['integer', '25'],
            'seo_indexed' => ['bool', ''],
            'slogan' => ['string', ['hu' => 'Szia', 'en' => 'Hi']],
        ], ['seo_page_size' => '50']));

        $settings = $groups->create(SeoSettings::class);
        $this->assertSame('', $settings->defaultTitle);
        $this->assertSame(50, $settings->pageSize);
        $this->assertFalse($settings->indexed);
        $this->assertSame('Szia', $settings->motto);
        $this->assertSame('Hi', $groups->create(SeoSettings::class, 'en')->motto);
    }

    public function testResetReadsTheValuesAgain(): void
    {
        $manager = $this->manager(['seo_default_title' => ['string', 'old']]);
        $groups = new SettingGroups($manager);
        $settings = $groups->create(SeoSettings::class);
        $unread = $groups->create(SeoSettings::class);
        $this->assertSame('old', $settings->defaultTitle);

        $this->store(['seo_default_title' => ['string', 'new']]);
        // the services are reset one by one, as between two messages of a worker
        $manager->reset();
        $groups->reset();

        $this->assertSame('new', $settings->defaultTitle);
        $this->assertSame('new', $unread->defaultTitle);
    }

    public function testTheMissingSettingsAreCreatedAndTheExistingOnesAreLeftAlone(): void
    {
        $existing = new Setting();
        $existing->setType('string');

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $by): ?Setting => 'seo_page_size' === $by['name'] ? $existing : null);
        $created = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('persist')->willReturnCallback(static function (Setting $setting) use (&$created): void {
            $created[$setting->getName()] = $setting;
        });
        $doctrine = $this->createStub(Registry::class);
        $doctrine->method('getRepository')->willReturn($repository);
        $doctrine->method('getManager')->willReturn($em);

        $result = new SettingGroupSynchronizer($doctrine, $this->manager(), [SeoSettings::class])->sync();

        $this->assertSame(['seo_default_title', 'seo_indexed', 'slogan'], $result['created']);
        $this->assertSame(['seo_page_size' => 'string instead of integer'], $result['mismatched']);
        $this->assertSame('Home', $created['seo_default_title']->getGeneralValue());
        $this->assertSame('1', $created['seo_indexed']->getGeneralValue());
        $this->assertFalse($created['seo_indexed']->isRequired());
        $this->assertNull($created['seo_indexed']->getCategory());
        $this->assertSame('Default title', $created['seo_default_title']->getDescription('en'));
        $this->assertTrue($created['slogan']->isCultureAware());
    }

    public function testTheServiceOfAGroupIsMadeByTheFactory(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(SeoSettings::class, new Definition(SeoSettings::class)->addTag('hg_settings.group'));

        new HgabkaSettingsExtension()->process($container);

        $this->assertSame([SeoSettings::class], $container->getParameter('hg_settings.groups'));
        $this->assertSame('create', $container->getDefinition(SeoSettings::class)->getFactory()[1]);
    }
}
