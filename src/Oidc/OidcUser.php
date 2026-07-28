<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Oidc;

final readonly class OidcUser
{
    /** @param array<string, mixed> $claims */
    public function __construct(
        public string $subject,
        public string $username,
        public string $email,
        public string $name,
        public array $claims,
    ) {
    }
}
