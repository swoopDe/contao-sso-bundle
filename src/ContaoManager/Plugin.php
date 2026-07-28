<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Config\ContainerBuilder;
use Contao\ManagerPlugin\Config\ExtensionPluginInterface;
use Contao\ManagerPlugin\Routing\RoutingPluginInterface;
use SwoopDe\ContaoSsoBundle\Security\OidcBackendAuthenticator;
use SwoopDe\ContaoSsoBundle\SwoopDeContaoSsoBundle;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouteCollection;
use SwoopDe\ContaoSsoBundle\Security\SsoRouteRequestMatcher;
use Symfony\Component\Config\Loader\LoaderInterface;


final class Plugin implements BundlePluginInterface, ExtensionPluginInterface, RoutingPluginInterface {
    public function getBundles(ParserInterface $parser): array {
        return [
            BundleConfig::create(SwoopDeContaoSsoBundle::class)
                ->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }

    public function getExtensionConfig(
        $extensionName,
        array $extensionConfigs,
        ContainerBuilder $container,
    ): array {
        if ('security' !== $extensionName) {
            return $extensionConfigs;
        }

        foreach($extensionConfigs as &$config) {
            if (!isset($config['firewalls']['contao_backend'])) {
                continue;
            }

            /*
             * Eigenen OIDC-Authenticator in die Contao-Backend-Firewall eintragen.
             */
            $config['firewalls']['contao_backend']['custom_authenticators']
                ??= [];

            if (!in_array(
                OidcBackendAuthenticator::class,
                $config['firewalls']['contao_backend']['custom_authenticators'],
                true,
            )) {
                $config['firewalls']['contao_backend']['custom_authenticators'][] =
                    OidcBackendAuthenticator::class;
            }

            /*
             * Login und Callback müssen ohne bestehende Anmeldung erreichbar sein.
             * Die Regel muss vor Contaos allgemeinen Backend-Regeln stehen.
             */
            $config['access_control'] ??= [];

            array_unshift(
                $config['access_control'],
                [
                    'request_matcher' => SsoRouteRequestMatcher::class,
                    'roles' => ['PUBLIC_ACCESS'],
                ],
            );
        }

        return $extensionConfigs;
    }

    public function getRouteCollection(
        LoaderResolverInterface $resolver,
        KernelInterface $kernel,
    ): ?RouteCollection {
        $file = __DIR__ . '/../../config/routes.yaml';

        $loader = $resolver->resolve($file);

        if (!$loader instanceof LoaderInterface) {
            return null;
        }

        $routes = $loader->load($file);

        return $routes instanceof RouteCollection
            ? $routes
            : null;
    }
}
