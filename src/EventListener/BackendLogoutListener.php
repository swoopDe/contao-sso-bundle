<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\EventListener;

use SwoopDe\ContaoSsoBundle\Debug\SsoDebugLogger;
use SwoopDe\ContaoSsoBundle\Oidc\OidcClient;
use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final class BackendLogoutListener
{
    private const ID_TOKEN_SECURITY_ATTRIBUTE =
        'swoop_de_contao_sso.id_token';

    private const ID_TOKEN_SESSION_KEY =
        'swoop_de_contao_sso.id_token';

    public function __construct(
        private readonly OidcClient $oidcClient,
        private readonly UrlGeneratorInterface $router,
        private readonly SsoDebugLogger $logger,
        private readonly SsoConfigurationProvider $configurationProvider,
    ) {
    }

    public function __invoke(LogoutEvent $event): void
    {
        $idToken = null;
        $idTokenSource = null;

        /*
         * Zuerst versuchen, das ID-Token aus dem Symfony
         * Security-Token zu lesen.
         */
        $securityToken = $event->getToken();

        if (
            null !== $securityToken
            && $securityToken->hasAttribute(
                self::ID_TOKEN_SECURITY_ATTRIBUTE,
            )
        ) {
            $storedToken = $securityToken->getAttribute(
                self::ID_TOKEN_SECURITY_ATTRIBUTE,
            );

            if (
                is_string($storedToken)
                && '' !== trim($storedToken)
            ) {
                $idToken = $storedToken;
                $idTokenSource = 'security_token';
            }
        }

        /*
         * Fallback: ID-Token aus der Session lesen.
         *
         * Das Security-Token-Attribut ist beim Logout nicht
         * in jeder Konstellation noch verfügbar.
         */
        $request = $event->getRequest();
        $session = $request->hasSession()
            ? $request->getSession()
            : null;

        if (null === $idToken && null !== $session) {
            $storedToken = $session->get(
                self::ID_TOKEN_SESSION_KEY,
            );

            if (
                is_string($storedToken)
                && '' !== trim($storedToken)
            ) {
                $idToken = $storedToken;
                $idTokenSource = 'session';
            }
        }

        /*
         * Auch bei deaktiviertem SSO nur get() verwenden.
         *
         * requireEnabled() würde einen Logout nach dem
         * Deaktivieren von SSO verhindern.
         */
        $configuration = $this->configurationProvider->get();

        $routeParameters = ['logout' => 1,];
        $localLoginParameter = null;

        /*
         * Nur wenn SSO deaktiviert wurde, ausdrücklich die
         * lokale Contao-Loginmaske aufrufen.
         *
         * Beispiel:
         * /admin/login?local=1
         */
        if (!$configuration->enabled) {
            $localLoginParameter =
                '' !== trim($configuration->localLoginParameter)
                    ? trim($configuration->localLoginParameter)
                    : 'local';

            $routeParameters[$localLoginParameter] = 1;
        }

        /*
         * Dynamische Contao-Login-URL:
         *
         * SSO aktiviert:
         * /admin/login
         *
         * SSO deaktiviert:
         * /admin/login?local=1
         */
        $returnUrl = $this->router->generate(
            'contao_backend_login',
            $routeParameters,
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        /*
         * Die Keycloak-Logout-URL erstellen.
         *
         * Bei vorhandenem ID-Token wird dieses als
         * id_token_hint übertragen. Dadurch kann Keycloak
         * die Sitzung direkt beenden.
         */
        $logoutUrl = $this->oidcClient->logoutUrl(
            $idToken,
            $returnUrl,
        );

        /*
         * Das ID-Token erst entfernen, nachdem die
         * Logout-URL vollständig erstellt wurde.
         */
        $session?->remove(
            self::ID_TOKEN_SESSION_KEY,
        );

        $this->logger->debug('Backend logout', [
            'sso_enabled' => $configuration->enabled,
            'has_id_token' => null !== $idToken,
            'id_token_source' => $idTokenSource,
            'local_login_parameter' => $localLoginParameter,
            'return_url' => $returnUrl,
            'logout_url' => $logoutUrl,
        ]);

        $event->setResponse(
            new RedirectResponse($logoutUrl),
        );
    }
}