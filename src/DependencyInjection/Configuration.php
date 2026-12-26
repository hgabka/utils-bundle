<?php

namespace Hgabka\UtilsBundle\DependencyInjection;

use Hgabka\UtilsBundle\Model\AbstractUser;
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
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_utils');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('recaptcha')
                ->children()
                    ->scalarNode('site_key')->end()
                    ->scalarNode('secret')->end()
                ->end()
                ->end()
                ->arrayNode('google')
                ->children()
                    ->scalarNode('api_key')->end()
                    ->scalarNode('client_id')->end()
                    ->scalarNode('client_secret')->end()
                ->end()
                ->end()
            ->arrayNode('system_info')
                ->info('The system information page of the admin and the health endpoint; its routes: routing_system_info.yaml')
                ->canBeEnabled()
                ->children()
                    ->integerNode('disk_warning_percent')->min(1)->max(99)->defaultValue(10)->end()
                    ->scalarNode('role')->info('Who sees the page and its menu item (not the health endpoint)')->cannotBeEmpty()->defaultValue('ROLE_SUPER_ADMIN')->treatNullLike('ROLE_SUPER_ADMIN')->end()
                ->end()
            ->end()
            ->scalarNode('backend_user_class')->defaultValue(AbstractUser::class)->end()
            ->scalarNode('public_access_role')->defaultValue('PUBLIC_ACCESS')->end()
            ->scalarNode('admin_firewall_name')->defaultValue('admin')->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
