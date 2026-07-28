<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Provider;

use SwoopDe\ContaoSsoBundle\Data\SsoConfiguration;
use SwoopDe\ContaoSsoBundle\Repository\SsoConfigurationRepository;

final class SsoConfigurationProvider
{
    public function __construct(
        private readonly SsoConfigurationRepository $repository,
    ) {
    }

    public function requireEnabled(): SsoConfiguration
    {
        $configuration = $this->get();
        $configuration->assertUsable();

        return $configuration;
    }

    public function get(): SsoConfiguration
    {
        return $this->repository->find();
    }

    /**
     * Bleibt aus Kompatibilitätsgründen bestehen.
     *
     * Da die Konfiguration nicht mehr gecacht wird,
     * muss hier nichts mehr gelöscht werden.
     */
    public function clearCache(): void
    {
    }
}