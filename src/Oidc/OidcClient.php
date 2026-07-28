<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Oidc;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use SwoopDe\ContaoSsoBundle\Data\SsoConfiguration;
use SwoopDe\ContaoSsoBundle\Exception\SsoAuthenticationException;
use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use SwoopDe\ContaoSsoBundle\Debug\SsoDebugLogger;

final class OidcClient {
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly SsoConfigurationProvider $configurationProvider,
        private readonly int $clockSkew = 60,
        private readonly SsoDebugLogger $logger,
    ) {
    }

    public function authorizationUrl(
        string $redirectUri,
        string $state,
        string $nonce,
        string $codeVerifier,
    ): string {

        $settings = $this->configurationProvider->requireEnabled();
        $configuration = $this->configuration($settings->issuer);

        $challenge = rtrim(
            strtr(
                base64_encode(
                    hash('sha256', $codeVerifier, true),
                ),
                '+/',
                '-_',
            ),
            '=',
        );

        return $configuration->authorizationEndpoint
            . '?'
            . http_build_query(
                [
                    'client_id' => $settings->clientId,
                    'redirect_uri' => $redirectUri,
                    'response_type' => 'code',
                    'scope' => implode(' ', $settings->scopes),
                    'state' => $state,
                    'nonce' => $nonce,
                    'code_challenge' => $challenge,
                    'code_challenge_method' => 'S256',
                ],
                '',
                '&',
                PHP_QUERY_RFC3986,
            );
    }

    private function configuration(
        string $issuer,
    ): OidcConfiguration {

        $issuer = rtrim($issuer, '/');

        if ('' === $issuer) {
            throw new SsoAuthenticationException(
                'The OIDC issuer is not configured.',
            );
        }

        return $this->cache->get(
            'swoop_de_contao_sso.discovery.' . sha1($issuer),
            function (
                ItemInterface $item,
            ) use ($issuer): OidcConfiguration {
                $item->expiresAfter(3600);

                $url = $issuer
                    . '/.well-known/openid-configuration';

                $this->logger->debug('OIDC Discovery URL', [
                    'url' => $url,
                ]);

                try {
                    $data = $this->httpClient
                        ->request('GET', $url)
                        ->toArray();
                } catch (Throwable $exception) {
                    throw new SsoAuthenticationException(
                        'The OIDC discovery document could not be loaded.',
                        0,
                        $exception,
                    );
                }

                $configuration =
                    OidcConfiguration::fromArray($data);



                $this->logger->debug('OIDC Discovery Result', [
                    'issuer' => $configuration->issuer,
                    'authorization_endpoint' => $configuration->authorizationEndpoint,
                    'token_endpoint' => $configuration->tokenEndpoint,
                    'jwks_uri' => $configuration->jwksUri,
                    'end_session_endpoint' => $configuration->endSessionEndpoint,
                ]);


                if (
                    $configuration->issuer
                    !== $issuer
                ) {
                    throw new SsoAuthenticationException(
                        'OIDC discovery returned a different issuer.',
                    );
                }

                return $configuration;
            },
        );
    }

    public function exchangeCode(
        string $code,
        string $redirectUri,
        string $codeVerifier,
    ): TokenSet {
        $settings = $this->configurationProvider->requireEnabled();
        $this->logger->debug('========== OIDC TOKEN EXCHANGE ==========');

        $this->logger->debug('Configuration', [
            'issuer' => $settings->issuer,
            'client_id' => $settings->clientId,
            'client_secret' => $settings->clientSecret,
            'redirect_uri' => $redirectUri,
        ]);

        $this->logger->debug('Authorization Code', [
            'code' => $code,
        ]);

        $this->logger->debug('PKCE', [
            'code_verifier' => $codeVerifier,
        ]);

        $configuration = $this->configuration($settings->issuer);

        $body = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ];

        $options = [
            'body' => $body,
        ];

        if ('' !== $settings->clientSecret) {
            /*
             * Symfony HttpClient erwartet bei auth_basic einen String:
             * "client-id:client-secret"
             */
            $options['auth_basic'] = sprintf(
                '%s:%s',
                $settings->clientId,
                $settings->clientSecret,
            );
        } else {
            /*
             * Öffentlicher Client ohne Client-Secret.
             */
            $options['body']['client_id'] = $settings->clientId;
        }

        $this->logger->debug('HTTP Request', [
            'url' => $configuration->tokenEndpoint,
            'options' => $options,
        ]);

        try {
            $response = $this->httpClient->request(
                'POST',
                $configuration->tokenEndpoint,
                $options,
            );

            $this->logger->debug('HTTP Response', [
                'status' => $response->getStatusCode(),
                'headers' => $response->getHeaders(false),
                'body' => $response->getContent(false),
            ]);

            /*
             * false verhindert, dass ein HTTP-Fehler hier bereits
             * als ClientException geworfen wird.
             */
            $data = $response->toArray(false);

            $this->logger->debug('Decoded JSON', [
                'data' => $data,
            ]);

        } catch (Throwable $exception) {
            throw new SsoAuthenticationException(
                'The OIDC token response could not be read.',
                0,
                $exception,
            );
        }

        if (
            !isset($data['access_token'], $data['id_token'])
            || !is_string($data['access_token'])
            || !is_string($data['id_token'])
        ) {
            $message = isset($data['error_description'])
            && is_string($data['error_description'])
                ? $data['error_description']
                : 'The OIDC provider returned no usable token set.';

            throw new SsoAuthenticationException($message);
        }

        return new TokenSet(
            accessToken: $data['access_token'],
            idToken: $data['id_token'],
            refreshToken: isset($data['refresh_token'])
            && is_string($data['refresh_token'])
                ? $data['refresh_token']
                : null,
        );
    }

    public function validateUser(
        TokenSet $tokens,
        string $expectedNonce,
    ): OidcUser {
        $settings = $this->configurationProvider->requireEnabled();
        $configuration = $this->configuration($settings->issuer);

        JWT::$leeway = $this->clockSkew;

        try {
            $claims = (array)JWT::decode(
                $tokens->idToken,
                JWK::parseKeySet(
                    $this->jwks($configuration->jwksUri),
                ),
            );
            $this->logger->debug('Decoded JWT', [
                'claims' => $claims,
            ]);
        } catch (Throwable $exception) {
            throw new SsoAuthenticationException(
                'The ID token is invalid.',
                0,
                $exception,
            );
        }

        if (($claims['iss'] ?? null) !== $configuration->issuer) {
            throw new SsoAuthenticationException(
                'The ID token issuer is invalid.',
            );
        }

        $audience = $claims['aud'] ?? null;

        $audiences = is_array($audience)
            ? $audience
            : [$audience];

        if (
            !in_array(
                $settings->clientId,
                $audiences,
                true,
            )
        ) {
            throw new SsoAuthenticationException(
                'The ID token audience is invalid.',
            );
        }

        if (
            count($audiences) > 1
            && ($claims['azp'] ?? null) !== $settings->clientId
        ) {
            throw new SsoAuthenticationException(
                'The ID token authorized party is invalid.',
            );
        }

        if (
            !isset($claims['nonce'])
            || !is_string($claims['nonce'])
            || !hash_equals(
                $expectedNonce,
                $claims['nonce'],
            )
        ) {
            throw new SsoAuthenticationException(
                'The ID token nonce is invalid.',
            );
        }

        $subject = $this->claim(
            $claims,
            $settings,
            'subject',
        );

        $email = $this->claim(
            $claims,
            $settings,
            'email',
        );

        $username = $this->claim(
            $claims,
            $settings,
            'username',
        );

        $name = $this->claim(
            $claims,
            $settings,
            'name',
        );

        if ('' === $subject) {
            throw new SsoAuthenticationException(
                'The OIDC subject claim is missing.',
            );
        }

        if ('' === $email) {
            throw new SsoAuthenticationException(
                'The OIDC email claim is missing.',
            );
        }

        if ('' === $username) {
            $localPart = strstr(
                $email,
                '@',
                true,
            );

            $username = false !== $localPart
                ? $localPart
                : $email;
        }

        if ('' === $name) {
            $name = $username;
        }

        return new OidcUser(
            subject: $subject,
            username: $username,
            email: $email,
            name: $name,
            claims: $claims,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function jwks(string $uri): array {
        return $this->cache->get(
            'swoop_de_contao_sso.jwks.' . sha1($uri),
            function (
                ItemInterface $item,
            ) use ($uri): array {
                $item->expiresAfter(3600);

                try {
                    return $this->httpClient
                        ->request('GET', $uri)
                        ->toArray();
                } catch (Throwable $exception) {
                    throw new SsoAuthenticationException(
                        'The OIDC JSON Web Key Set could not be loaded.',
                        0,
                        $exception,
                    );
                }
            },
        );
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function claim(
        array $claims,
        SsoConfiguration $settings,
        string $logicalName,
    ): string {
        $claimName = $settings->claims[$logicalName] ?? null;

        if (
            !is_string($claimName)
            || '' === $claimName
            || !isset($claims[$claimName])
            || !is_scalar($claims[$claimName])
        ) {
            return '';
        }

        return trim(
            (string)$claims[$claimName],
        );
    }

    public function logoutUrl(?string $idToken, string $postLogoutRedirectUri): string {
    /*
     * Beim Logout nicht requireEnabled() verwenden.
     *
     * So kann eine bestehende Keycloak-Sitzung noch beendet werden,
     * wenn SSO im Backend zwischenzeitlich deaktiviert wurde.
     */
        $settings = $this->configurationProvider->get();

        $this->logger->debug('OIDC logout URL requested', [
            'issuer' => $settings->issuer,
            'client_id' => $settings->clientId,
            'has_id_token' => null !== $idToken && '' !== trim($idToken),
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ]);

        if ('' === trim($settings->issuer) || '' === trim($settings->clientId)) {
            $this->logger->debug(
                'OIDC logout skipped because issuer or client ID is missing.',
            );

            return $postLogoutRedirectUri;
        }

        $configuration = $this->configuration(
            $settings->issuer,
        );

        $endpoint = $configuration->endSessionEndpoint;

        if (null === $endpoint || '' === trim($endpoint)) {
            $this->logger->debug(
                'OIDC logout skipped because no end_session_endpoint exists.',
            );

            return $postLogoutRedirectUri;
        }

        $query = [
            'client_id' => $settings->clientId,
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ];

        if (
            null !== $idToken
            && '' !== trim($idToken)
        ) {
            $query['id_token_hint'] = $idToken;
        }

        $url = $endpoint
            . '?'
            . http_build_query(
                $query,
                '',
                '&',
                PHP_QUERY_RFC3986,
            );

        $this->logger->debug('OIDC logout URL generated', [
            'endpoint' => $endpoint,
            'has_id_token_hint' => isset($query['id_token_hint']),
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ]);

        return $url;
    }
}