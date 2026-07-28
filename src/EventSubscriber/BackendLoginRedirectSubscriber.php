<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\EventSubscriber;

use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class BackendLoginRedirectSubscriber implements EventSubscriberInterface {
    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly SsoConfigurationProvider $configurationProvider,
    ) {
    }

    public static function getSubscribedEvents(): array {
        return [
            KernelEvents::REQUEST => [
                'onKernelRequest',
                8,
            ],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void {
        if (!$event->isMainRequest()) {
            return;
        }

        $configuration = $this->configurationProvider->get();

        /*
         * SSO deaktiviert.
         */
        if (!$configuration->enabled) {
            return;
        }

        /*
         * Kein automatischer Redirect.
         */
        if (!$configuration->autoRedirect) {
            return;
        }

        /*
         * Bereits angemeldet.
         */
        $token = $this->tokenStorage->getToken();

        if (null !== $token && null !== $token->getUser()) {
            return;
        }

        $request = $event->getRequest();

        /*
         * Nur auf der Contao-Loginseite umleiten.
         */
        if ('contao_backend_login' !== $request->attributes->get('_route')) {
            return;
        }

        /*
         * Nach einem bewussten Logout niemals sofort wieder
         * zum OIDC-Provider weiterleiten.
         */
        if ($request->query->getBoolean('logout')) {
            return;
        }

        $localLoginParameter =
            '' !== trim($configuration->localLoginParameter)
                ? trim($configuration->localLoginParameter)
                : 'local';

        /*
        * Lokalen Login erlauben.
        *
        * Beispiel:
        * /admin/login?local=1
        */
        if ($request->query->getBoolean($localLoginParameter)) {
            return;
        }


        /*
         * Redirect-Ziel bestimmen.
         */
        $target = $request->query->get('redirect');

        if (!is_string($target) || '' === $target) {
            $target = $this->router->generate(
                'contao_backend',
            );
        }

        /*
         * Niemals auf die Loginseite zurückleiten,
         * sonst entstehen Redirect-Schleifen.
         */
        $backendLogin = $this->router->generate('contao_backend_login',);

        if ($target === $backendLogin || str_starts_with($target, $backendLogin . '?',)) {
            $target = $this->router->generate('contao_backend',);
        }

        $event->setResponse(
            new RedirectResponse(
                $this->router->generate(
                    'swoop_de_contao_sso_login',
                    [
                        'target' => $target,
                    ],
                ),
            ),
        );
    }
}