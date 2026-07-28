<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Controller;

use SwoopDe\ContaoSsoBundle\Oidc\OidcClient;
use SwoopDe\ContaoSsoBundle\Security\LoginStateManager;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LoginController
{
    public function __construct(
        private readonly OidcClient $oidcClient,
        private readonly LoginStateManager $stateManager,
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    #[Route(
        path: '/sso/login',
        name: 'swoop_de_contao_sso_login',
        defaults: [
            '_scope' => 'backend',
            '_token_check' => false,
        ],
        methods: ['GET'],
    )]
    public function __invoke(Request $request): RedirectResponse
    {
        $targetPath = $request->query->getString('target');

        $state = $this->stateManager->create(
            $request,
            '' !== $targetPath ? $targetPath : null,
        );

        $redirectUri = $this->router->generate(
            'swoop_de_contao_sso_callback',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        return new RedirectResponse(
            $this->oidcClient->authorizationUrl(
                $redirectUri,
                (string) $state['state'],
                (string) $state['nonce'],
                (string) $state['code_verifier'],
            ),
        );
    }
}