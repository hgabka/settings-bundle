<?php

namespace Hgabka\SettingsBundle\DependencyInjection;

use InvalidArgumentException;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
readonly class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     *
     * @throws InvalidArgumentException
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
            ->arrayNode('not_found_log')
                ->info('Collects the addresses that ended in a 404, so that they can be redirected from the admin')
                ->canBeEnabled()
                ->children()
                    ->integerNode('max_entries')->min(1)->defaultValue(1000)->end()
                    ->booleanNode('only_with_referer')
                        ->info('Only the addresses something linked to: keeps the guesses of robots out')
                        ->defaultFalse()
                    ->end()
                    ->scalarNode('ignored_user_agents')
                        ->info('Regular expression of user agents whose requests are not kept (scanners and scripts, not the search engines); requests without a user agent are never kept. null: keep every user agent')
                        ->defaultValue('/curl|wget|python|go-http|httpclient|libwww|java\/|okhttp|scrapy|masscan|zgrab|nmap|nikto|sqlmap|nuclei|headless/i')
                    ->end()
                    ->arrayNode('ignore')
                        ->info('Regular expressions of paths not worth keeping (besides files, admin and robot probes)')
                        ->scalarPrototype()->end()
                        ->defaultValue([])
                    ->end()
                ->end()
            ->end()
            ->arrayNode('overrides')
                ->info('Values given by the environment, by the name of the setting; they win over the database. null: not overridden')
                ->useAttributeAsKey('name')
                ->normalizeKeys(false)
                ->scalarPrototype()->end()
                ->defaultValue([])
            ->end()
            ->arrayNode('api')
                ->info('The headless JSON API (the routes are opt-in: Resources/config/routing_api.yaml)')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('public')
                        ->info('Names of the settings anybody may read on GET /settings/{locale}')
                        ->scalarPrototype()->end()
                        ->defaultValue([])
                    ->end()
                ->end()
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
