<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class SwoopDeContaoSsoExtension extends Extension
{
    public function getAlias(): string
    {
        return 'swoop_de_contao_sso';
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        // Konfiguration nur validieren.
        $this->processConfiguration(
            new Configuration(),
            $configs,
        );

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__.'/../../config'),
        );

        $loader->load('services.yaml');
    }
}