<?php

namespace Hgabka\SettingsBundle\Tests\DependencyInjection;

use Hgabka\SettingsBundle\DependencyInjection\Configuration;
use Hgabka\SettingsBundle\DependencyInjection\HgabkaSettingsExtension;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Model\BoolSettingType;
use Hgabka\SettingsBundle\Model\SettingTypeInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @coversNothing
 */
class ExtensionTest extends TestCase
{
    public function testRoleDefaults(): void
    {
        $config = new Processor()->processConfiguration(new Configuration(), []);

        $this->assertSame(['editor_role' => 'ROLE_SETTING_ADMIN', 'creator_role' => 'ROLE_SUPER_ADMIN', 'show_search' => false, 'not_found_log' => ['enabled' => false, 'max_entries' => 1000, 'only_with_referer' => false, 'ignored_user_agents' => $config['not_found_log']['ignored_user_agents'], 'ignore' => []], 'overrides' => [], 'api' => ['public' => []], 'cache' => ['pool' => null, 'ttl' => null]], $config);
    }

    public function testRolesBecomeParameters(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([['editor_role' => 'ROLE_E', 'creator_role' => 'ROLE_C']], $container);

        $this->assertSame('ROLE_E', $container->getParameter('hg_settings.editor_role'));
        $this->assertSame('ROLE_C', $container->getParameter('hg_settings.creator_role'));
    }

    public function testTheSearchIsOffUnlessConfigured(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([[]], $container);
        $this->assertFalse($container->getParameter('hg_settings.show_search'));

        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([['show_search' => true]], $container);
        $this->assertTrue($container->getParameter('hg_settings.show_search'));
    }

    public function testTheMissingPageLogIsOptIn(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([[]], $container);
        $this->assertFalse($container->hasDefinition('hg_settings.admin.not_found'));

        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([['not_found_log' => true]], $container);
        $this->assertTrue($container->hasDefinition('hg_settings.admin.not_found'));
    }

    public function testTheDefaultCacheIsTheFilesystemPool(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([[]], $container);

        $this->assertSame('hg_settings.cache.filesystem', (string) $container->getAlias('hg_settings.cache'));
        $this->assertNull($container->getParameter('hg_settings.cache.ttl'));
        $this->assertTrue($container->hasDefinition('hg_settings.cache.filesystem'));
    }

    public function testTheCachePoolAndTheTtlAreConfigurable(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([['cache' => ['pool' => 'cache.hgabka_settings', 'ttl' => 3600]]], $container);

        $this->assertSame('cache.hgabka_settings', (string) $container->getAlias('hg_settings.cache'));
        $this->assertSame(3600, $container->getParameter('hg_settings.cache.ttl'));
    }

    public function testSettingTypesAreAutoconfigured(): void
    {
        $container = new ContainerBuilder();
        new HgabkaSettingsExtension()->load([[]], $container);

        $conditionals = $container->getAutoconfiguredInstanceof();
        $this->assertArrayHasKey(SettingTypeInterface::class, $conditionals);
        $this->assertArrayHasKey('hg_setting.setting_type', $conditionals[SettingTypeInterface::class]->getTags());
    }

    public function testCompilerPassRegistersTaggedTypesInTheManager(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(SettingsManager::class, new Definition(SettingsManager::class));
        $container->setDefinition('type.bool', new Definition(BoolSettingType::class)->addTag('hg_setting.setting_type', ['alias' => 'b']));
        $container->setDefinition('type.other', new Definition(BoolSettingType::class)->addTag('hg_setting.setting_type'));

        new HgabkaSettingsExtension()->process($container);

        $calls = $container->getDefinition(SettingsManager::class)->getMethodCalls();
        $this->assertCount(2, $calls);
        $this->assertSame('addType', $calls[0][0]);
        $this->assertSame('b', $calls[0][1][1]);
        $this->assertSame('type.other', $calls[1][1][1]);
    }

    public function testCompilerPassDoesNothingWithoutManager(): void
    {
        $container = new ContainerBuilder();

        new HgabkaSettingsExtension()->process($container);

        $this->assertFalse($container->has(SettingsManager::class));
    }
}
