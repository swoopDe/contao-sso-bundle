<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CallbackController
{
    #[Route(
        path: '/sso/callback',
        name: 'swoop_de_contao_sso_callback',
        defaults: [
            '_scope' => 'backend',
            '_token_check' => false,
        ],
        methods: ['GET'],
    )]
    public function __invoke(): Response
    {
        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
