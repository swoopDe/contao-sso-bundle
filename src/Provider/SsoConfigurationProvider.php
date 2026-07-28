<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Provider;

use Psr\Cache\CacheItemPoolInterface;
use SwoopDe\ContaoSsoBundle\Data\SsoConfiguration;
use SwoopDe\ContaoSsoBundle\Repository\SsoConfigurationRepository;

final class SsoConfigurationProvider
{
    private const CACHE_KEY =
        'swoop_de_contao_sso.configuration';

    public function __construct(
        private readonly SsoConfigurationRepository $repository,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    public function get(): SsoConfiguration
    {
        $item = $this->cache->getItem(
            self::CACHE_KEY,
        );

        if ($item->isHit()) {
            $configuration = $item->get();

            if ($configuration instanceof SsoConfiguration) {
                return $configuration;
            }
        }

        $configuration = $this->repository->find();

        $item->set($configuration);
        $item->expiresAfter(300);

        $this->cache->save($item);

        return $configuration;
    }

    public function requireEnabled(): SsoConfiguration
    {
        $configuration = $this->get();
        $configuration->assertUsable();

        return $configuration;
    }

    public function clearCache(): void
    {
        $this->cache->deleteItem(
            self::CACHE_KEY,
        );
    }
}