<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Oidc;

final readonly class TokenSet
{
    public function __construct(
        public string $accessToken,
        public string $idToken,
        public ?string $refreshToken,
    ) {
    }
}
