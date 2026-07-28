<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Oidc;

use UnexpectedValueException;

final readonly class OidcConfiguration {
    public function __construct(
        public string $issuer,
        public string $authorizationEndpoint,
        public string $tokenEndpoint,
        public string $jwksUri,
        public ?string $endSessionEndpoint,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self {
        foreach(['issuer', 'authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $key) {
            if (!isset($data[$key]) || !is_string($data[$key]) || '' === trim($data[$key])) {
                throw new UnexpectedValueException(sprintf('OIDC discovery is missing "%s".', $key));
            }
        }

        return new self(
            rtrim($data['issuer'], '/'),
            $data['authorization_endpoint'],
            $data['token_endpoint'],
            $data['jwks_uri'],
            isset($data['end_session_endpoint']) && is_string($data['end_session_endpoint'])
                ? $data['end_session_endpoint']
                : null,
        );
    }
}
