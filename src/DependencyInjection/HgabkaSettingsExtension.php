<?php

namespace Hgabka\SettingsBundle\DependencyInjection;

use Exception;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\SettingsBundle\Model\SettingTypeInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Reference;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaSettingsExtension extends Extension implements CompilerPassInterface
{
    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $container->setParameter('hg_settings.editor_role', $config['editor_role']);
        $container->setParameter('hg_settings.creator_role', $config['creator_role']);
        $container->setParameter('hg_settings.show_search', $config['show_search']);
        $container->setParameter('hg_settings.overrides', $config['overrides']);
        $container->setParameter('hg_settings.cache.ttl', $config['cache']['ttl']);
        $container->setAlias('hg_settings.cache', $config['cache']['pool'] ?? 'hg_settings.cache.filesystem');

        if ($config['not_found_log']['enabled']) {
            $container->setParameter('hg_settings.not_found_log.max_entries', $config['not_found_log']['max_entries']);
            $container->setParameter('hg_settings.not_found_log.ignore', $config['not_found_log']['ignore']);
            $container->setParameter('hg_settings.not_found_log.only_with_referer', $config['not_found_log']['only_with_referer']);
            $container->setParameter('hg_settings.not_found_log.ignored_user_agents', $config['not_found_log']['ignored_user_agents']);
            $loader->load('not_found.yaml');
        }

        $container
            ->registerForAutoconfiguration(SettingTypeInterface::class)
            ->addTag('hg_setting.setting_type')
        ;
    }

    /**
     * @throws InvalidArgumentException
     * @throws ServiceNotFoundException
     */
    public function process(ContainerBuilder $container): void
    {
        // always first check if the primary service is defined
        if (!$container->has(SettingsManager::class)) {
            return;
        }

        $definition = $container->findDefinition(SettingsManager::class);

        // find all service IDs with the app.mail_transport tag
        $taggedServices = $container->findTaggedServiceIds('hg_setting.setting_type');

        foreach ($taggedServices as $id => $tags) {
            foreach ($tags as $attributes) {
                $type = new Reference($id);
                $definition->addMethodCall('addType', [
                    $type,
                    $attributes['alias'] ?? $id,
                ]);
            }
        }
    }
}
