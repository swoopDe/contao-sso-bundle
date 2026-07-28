<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\EventListener;

use SwoopDe\ContaoSsoBundle\Oidc\OidcClient;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final class BackendLogoutListener
{
    private const ID_TOKEN_SECURITY_ATTRIBUTE =
        'swoop_de_contao_sso.id_token';

    public function __construct(
        private readonly OidcClient $oidcClient,
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    public function __invoke(LogoutEvent $event): void
    {
        $idToken = null;
        $token = $event->getToken();

        if (
            null !== $token
            && $token->hasAttribute(self::ID_TOKEN_SECURITY_ATTRIBUTE)
        ) {
            $storedToken = $token->getAttribute(
                self::ID_TOKEN_SECURITY_ATTRIBUTE,
            );

            if (is_string($storedToken) && '' !== $storedToken) {
                $idToken = $storedToken;
            }
        }

        /*
         * Dynamische Contao-Login-URL:
         * /admin/login, /contao/login usw.
         */
        $returnUrl = $this->router->generate(
            'contao_backend_login',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        /*
         * Auch ohne ID-Token immer den OIDC-Logout aufrufen.
         * Der OidcClient sendet zusätzlich die client_id.
         */
        $logoutUrl = $this->oidcClient->logoutUrl(
            $idToken,
            $returnUrl,
        );

        $event->setResponse(
            new RedirectResponse($logoutUrl),
        );
    }
}