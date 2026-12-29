<?php

namespace Hgabka\SettingsBundle\Tests\Helper;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\ORM\EntityRepository;
use Exception;
use FilesystemIterator;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Model\BoolSettingType;
use Hgabka\SettingsBundle\Model\IntegerSettingType;
use Hgabka\SettingsBundle\Model\StringSettingType;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * @coversNothing
 */
class SettingsManagerTest extends TestCase
{
    private string $cacheDir;

    /** @var list<Setting> */
    private array $settings = [];

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/hg_settings_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->cacheDir)) {
            return;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->cacheDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->cacheDir);
    }

    public function testGetReadsTypedGeneralValue(): void
    {
        $this->setting('site_name', 'string', 'Acme');
        $this->setting('per_page', 'integer', '25');
        $this->setting('maintenance', 'bool', '1');
        $manager = $this->manager();

        $this->assertSame('Acme', $manager->get('site_name'));
        $this->assertSame(25, $manager->get('per_page'));
        $this->assertTrue($manager->get('maintenance'));
    }

    public function testCultureAwareSettingReturnsValuePerLocale(): void
    {
        $this->setting('slogan', 'string', null, ['hu' => 'Szlogen', 'en' => 'Slogan']);
        $manager = $this->manager();

        $this->assertSame('Szlogen', $manager->get('slogan'));
        $this->assertSame('Slogan', $manager->get('slogan', 'en'));
    }

    public function testUnknownSettingReturnsDefault(): void
    {
        $manager = $this->manager();

        $this->assertNull($manager->get('missing'));
        $this->assertSame('fallback', $manager->get('missing', null, 'fallback'));
    }

    public function testMagicGetterConvertsCamelCaseToSnakeCase(): void
    {
        $this->setting('site_name', 'string', 'Acme');
        $this->setting('per_page', 'integer', '25');
        $manager = $this->manager();

        $this->assertSame('Acme', $manager->getSiteName());
        $this->assertSame(25, $manager->getPerPage());
    }

    public function testAddingAConstraintReplacesTheOneOfTheSameClass(): void
    {
        $manager = $this->manager();
        $first = new NotBlank(message: 'first');
        $second = new NotBlank(message: 'second');
        $options = ['constraints' => [$first, new Email()]];

        $manager->addConstraints($options, [$second]);

        $this->assertCount(2, $options['constraints']);
        $this->assertContains($second, $options['constraints']);
        $this->assertNotContains($first, $options['constraints']);
        $this->assertSame([0, 1], array_keys($options['constraints']));
    }

    public function testMagicCallRejectsOtherVerbs(): void
    {
        $this->expectException(Exception::class);
        $this->manager()->setSiteName('x');
    }

    public function testCacheIsRegeneratedFromTheDatabaseOnFirstAccess(): void
    {
        $this->setting('site_name', 'string', 'Acme');
        $manager = $this->manager();

        $data = $manager->getCacheData();

        $this->assertSame(['value' => ['hu' => 'Acme', 'en' => 'Acme'], 'type' => 'string'], $data['site_name']);
    }

    public function testAddAndRemoveSettingToCache(): void
    {
        $manager = $this->manager();
        $manager->getCacheData();
        $setting = $this->setting('new_one', 'string', 'value');

        $this->assertTrue($manager->addSettingToCache($setting));
        $this->assertArrayHasKey('new_one', $manager->getCacheData());

        $this->assertTrue($manager->removeFromCache('new_one'));
        $this->assertArrayNotHasKey('new_one', $manager->getCacheData());
    }

    public function testAnyCachePoolCanStoreTheSettings(): void
    {
        $this->setting('a', 'string', '1');
        $pool = new ArrayAdapter();
        $manager = $this->manager($pool);

        $this->assertSame(['a'], array_keys($manager->getCacheData()));
        $this->assertTrue($pool->hasItem(SettingsManager::CACHE_KEY));
        $this->assertSame('1', $manager->get('a'));
    }

    public function testClearingTheCacheLeavesTheOtherItemsOfASharedPool(): void
    {
        $pool = new ArrayAdapter();
        $other = $pool->getItem('other_bundle');
        $pool->save($other->set('keep me'));
        $this->setting('a', 'string', '1');
        $manager = $this->manager($pool);
        $manager->getCacheData();

        $manager->clearCache();

        $this->assertFalse($pool->hasItem(SettingsManager::CACHE_KEY));
        $this->assertSame('keep me', $pool->getItem('other_bundle')->get());
    }

    public function testTheCachedSettingsExpireAfterTheTtl(): void
    {
        $this->setting('a', 'string', '1');
        $pool = new ArrayAdapter();
        $this->manager($pool, 600)->getCacheData();

        $expiry = $pool->getItem(SettingsManager::CACHE_KEY)->getMetadata()[ItemInterface::METADATA_EXPIRY];

        $this->assertEqualsWithDelta(time() + 600, $expiry, 5);
    }

    public function testWithoutTtlTheCachedSettingsDoNotExpire(): void
    {
        $this->setting('a', 'string', '1');
        $pool = new ArrayAdapter();
        $this->manager($pool)->getCacheData();

        $this->assertArrayNotHasKey(ItemInterface::METADATA_EXPIRY, $pool->getItem(SettingsManager::CACHE_KEY)->getMetadata());
    }

    public function testClearCacheForcesRegeneration(): void
    {
        $this->setting('a', 'string', '1');
        $manager = $this->manager();
        $manager->getCacheData();
        $this->setting('b', 'string', '2');

        $manager->clearCache();

        $this->assertSame(['a', 'b'], array_keys($manager->getCacheData()));
    }

    public function testGetValuesReturnsAllTypedValues(): void
    {
        $this->setting('site_name', 'string', 'Acme');
        $this->setting('per_page', 'integer', '25');
        $this->setting('slogan', 'string', null, ['hu' => 'Szlogen', 'en' => 'Slogan']);
        $manager = $this->manager();

        $this->assertSame(['site_name' => 'Acme', 'per_page' => 25, 'slogan' => 'Szlogen'], $manager->getValues());
        $this->assertSame('Slogan', $manager->getValues('en')['slogan']);
    }

    public function testReplaceSettingsSubstitutesScalarValues(): void
    {
        $this->setting('site_name', 'string', 'Acme');
        $this->setting('per_page', 'integer', '25');
        $this->setting('maintenance', 'bool', '1');
        $manager = $this->manager();

        $result = $manager->replaceSettings('[site_name] shows [per_page] items, maintenance=[maintenance]', '[', ']');

        $this->assertSame('Acme shows 25 items, maintenance=[maintenance]', $result);
    }

    public function testReplaceSettingsCallbackCanTransformValues(): void
    {
        $this->setting('site_name', 'string', 'Acme');

        $result = $this->manager()->replaceSettings('{site_name}', '{', '}', static fn ($value, string $name): string => strtoupper($value));

        $this->assertSame('ACME', $result);
    }

    public function testTypesAreSortedByPriorityAndResolvedById(): void
    {
        $manager = $this->manager();

        $this->assertInstanceOf(IntegerSettingType::class, $manager->getType('integer'));
        $this->assertSame(['string', 'integer', 'bool'], array_map(static fn ($type): string => $type->getId(), array_values($manager->getTypes())));
        $this->assertSame(['string', 'integer', 'bool'], array_values($manager->getTypeChoices()));
    }

    public function testTheTypesKeepTheirAliasesAfterTheSorting(): void
    {
        $this->assertSame(['string', 'integer', 'bool'], array_keys($this->manager()->getTypes()));
    }

    public function testUnknownTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->manager()->getType('nope');
    }

    public function testEmptyTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->manager()->getType('');
    }

    public function testSetValuesByCulturesTransformsPerLocale(): void
    {
        $setting = new Setting()->setType('integer')->setCultureAware(true);

        $this->manager()->setValuesByCultures($setting, ['hu' => '12', 'en' => '']);

        $this->assertSame('12', $setting->translate('hu')->getValue());
        $this->assertNull($setting->translate('en')->getValue());
    }

    public function testAddConstraintsAcceptsSingleConstraintOrList(): void
    {
        $manager = $this->manager();
        $options = [];

        $manager->addConstraints($options, new NotBlank());
        $manager->addConstraints($options, [new Email()]);

        $this->assertCount(2, $options['constraints']);
    }

    public function testAddConstraintsWithoutUniquenessKeepsExistingOnes(): void
    {
        $manager = $this->manager();
        $options = ['constraints' => [new NotBlank()]];

        $manager->addConstraints($options, [new NotBlank()], false);

        $this->assertCount(2, $options['constraints']);
    }

    public function testEmptyConstraintsLeaveOptionsUntouched(): void
    {
        $manager = $this->manager();
        $options = ['a' => 1];

        $manager->addConstraints($options, []);

        $this->assertSame(['a' => 1], $options);
    }

    public function testLocalesComeFromUtils(): void
    {
        $this->assertSame(['hu', 'en'], $this->manager()->getLocales());
    }

    private function setting(string $name, string $type, ?string $general, array $translated = []): Setting
    {
        $setting = new Setting()->setName($name)->setType($type)->setGeneralValue($general)->setCultureAware([] !== $translated);
        foreach ($translated as $locale => $value) {
            $setting->translate($locale)->setValue($value);
        }

        return $this->settings[] = $setting;
    }

    private function manager(?CacheItemPoolInterface $pool = null, ?int $ttl = null): SettingsManager
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findAll')->willReturnCallback(fn (): array => $this->settings);
        $doctrine = $this->createStub(Registry::class);
        $doctrine->method('getRepository')->willReturn($repository);

        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);
        $utils->method('getCurrentLocale')->willReturnCallback(static fn (?string $locale = null): string => $locale ?? 'hu');

        $manager = new SettingsManager($doctrine, $utils, $pool ?? new FilesystemAdapter('systemsettings', 0, $this->cacheDir), $ttl);
        $manager->addType(new StringSettingType(), 'string');
        $manager->addType(new IntegerSettingType(), 'integer');
        $manager->addType(new BoolSettingType(), 'bool');

        return $manager;
    }
}
