<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Debug;

final readonly class SsoDebugConfiguration {
    public function __construct(
        public bool $enabled,
        public bool $includeCredentials,
    ) {
    }

    public function mayIncludeCredentials(): bool {
        return $this->enabled && $this->includeCredentials;
    }
}