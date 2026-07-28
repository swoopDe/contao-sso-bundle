<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

final class SsoRouteRequestMatcher implements RequestMatcherInterface
{
    private const PUBLIC_ROUTES = [
        'swoop_de_contao_sso_login',
        'swoop_de_contao_sso_callback',
        //'swoop_de_contao_sso_logout', //nicht mehr benötigt
    ];

    public function matches(Request $request): bool
    {
        $route = $request->attributes->get('_route');

        return is_string($route)
            && in_array($route, self::PUBLIC_ROUTES, true);
    }
}