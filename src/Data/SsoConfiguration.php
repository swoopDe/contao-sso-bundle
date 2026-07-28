<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Data;

use RuntimeException;
use function in_array;

final readonly class SsoConfiguration {
    /**
     * @param list<string> $scopes
     * @param list<int>    $defaultGroups
     *
     * @param array{
     *     subject: string,
     *     username: string,
     *     email: string,
     *     name: string
     * }                   $claims
     */
    public function __construct(
        public bool $enabled,
        public string $issuer,
        public string $clientId,
        public string $clientSecret,
        public array $scopes,
        public bool $autoRedirect,
        public string $localLoginParameter,
        public bool $autoCreateUsers,
        public bool $linkByEmail,
        public bool $linkByUsername,
        public bool $updateProfile,
        public array $defaultGroups,
        public array $claims,
    ) {
    }

    public static function disabled(): self {
        return new self(
            enabled: false,
            issuer: '',
            clientId: '',
            clientSecret: '',
            scopes: [
                'openid',
                'profile',
                'email',
            ],
            autoRedirect: false,
            localLoginParameter: 'local',
            autoCreateUsers: false,
            linkByEmail: true,
            linkByUsername: false,
            updateProfile: true,
            defaultGroups: [],
            claims: [
                'subject' => 'sub',
                'username' => 'preferred_username',
                'email' => 'email',
                'name' => 'name',
            ],
        );
    }

    public function assertUsable(): void {
        if (!$this->enabled) {
            throw new RuntimeException(
                'OpenID Connect SSO is disabled.',
            );
        }

        if ('' === $this->issuer) {
            throw new RuntimeException(
                'The OIDC issuer is not configured.',
            );
        }

        if ('' === $this->clientId) {
            throw new RuntimeException(
                'The OIDC client ID is not configured.',
            );
        }

        if ('' === $this->clientSecret) {
            throw new RuntimeException(
                'The OIDC client secret is not configured.',
            );
        }

        if (!in_array('openid', $this->scopes, true)) {
            throw new RuntimeException(
                'The OIDC scope "openid" is required.',
            );
        }
    }
}