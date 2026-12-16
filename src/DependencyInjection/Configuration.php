<?php

namespace Hgabka\SettingsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_settings');
        $rootNode = $treeBuilder->getRootNode();
        $rootNode
            ->children()
            ->scalarNode('editor_role')->cannotBeEmpty()->defaultValue('ROLE_SETTING_ADMIN')->end()
            ->scalarNode('creator_role')->cannotBeEmpty()->defaultValue('ROLE_SUPER_ADMIN')->end()
            ->booleanNode('show_search')
                ->info('Shows a search field above the list of the settings (searches in the descriptions)')
                ->defaultFalse()
            ->end()
            ->arrayNode('cache')
                ->addDefaultsIfNotSet()
                ->children()
                    ->scalarNode('pool')
                        ->info('Service id of the cache pool of the settings (any Symfony cache pool: filesystem, Redis, ...); null: a filesystem cache in the cache directory of the kernel')
                        ->defaultNull()
                    ->end()
                    ->integerNode('ttl')
                        ->info('Lifetime of the cached settings in seconds; null: until they are cleared')
                        ->defaultNull()
                        ->min(1)
                    ->end()
                ->end()
            ->end()
            ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
