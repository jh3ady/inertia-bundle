<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle;

use Jh3ady\InertiaBundle\Twig\InertiaExtension;
use Jh3ady\InertiaBundle\Twig\InertiaRuntime;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class InertiaBundle extends AbstractBundle
{
    protected string $extensionAlias = 'inertia';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('root_view')
                    ->defaultValue('app.html.twig')
                    ->info('Twig template rendered on the initial page load.')
                ->end()
                ->scalarNode('root_id')
                    ->defaultValue('app')
                    ->info('Id of the mount element; must match createInertiaApp({ id }).')
                ->end()
                ->scalarNode('version')
                    ->defaultNull()
                    ->info('Asset version used to invalidate stale Inertia visits.')
                ->end()
            ->end();
    }

    /**
     * @param array{root_view: string, root_id: string, version: string|null} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(Inertia::class)
            ->args([
                service('request_stack'),
                service('twig'),
                $config['root_view'],
                $config['version'],
            ])
            ->tag('kernel.reset', ['method' => 'reset']);

        $services->set(InertiaRuntime::class)
            ->args([
                service('request_stack'),
                $config['root_id'],
            ])
            ->tag('twig.runtime');

        $services->set(InertiaExtension::class)
            ->tag('twig.extension');
    }
}
