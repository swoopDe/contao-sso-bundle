<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Security;

use Contao\CoreBundle\Framework\ContaoFramework;
use SwoopDe\ContaoSsoBundle\Exception\SsoAuthenticationException;
use SwoopDe\ContaoSsoBundle\Model\SsoConfigurationModel;
use SwoopDe\ContaoSsoBundle\Oidc\OidcClient;
use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use SwoopDe\ContaoSsoBundle\User\BackendUserProvisioner;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use SwoopDe\ContaoSsoBundle\Debug\SsoDebugLogger;
use Throwable;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Contao\Model\Collection;
use Symfony\Component\Security\Core\User\UserInterface;

final class OidcBackendAuthenticator extends AbstractAuthenticator {
    private const ID_TOKEN_SECURITY_ATTRIBUTE =
        'swoop_de_contao_sso.id_token';

    private const TARGET_PATH_SESSION_KEY =
        '_swoop_de_contao_sso_target_path';

    /**
     * @param UserProviderInterface<UserInterface> $backendUserProvider
     */
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly OidcClient $oidcClient,
        private readonly LoginStateManager $stateManager,
        private readonly BackendUserProvisioner $provisioner,
        private readonly UserProviderInterface $backendUserProvider,
        private readonly UrlGeneratorInterface $router,
        private readonly SsoConfigurationProvider $configurationProvider,
        private readonly SsoDebugLogger $logger,
    ) {
    }

    public function supports(Request $request): bool {
        $configuration = $this->getConfiguration();

        if (null === $configuration || !$configuration->enabled) {
            return false;
        }

        return $request->attributes->get('_route')
            === 'swoop_de_contao_sso_callback';
    }

    public function authenticate(Request $request): SelfValidatingPassport {
        $error = $request->query->getString('error');

        if ('' !== $error) {
            throw new SsoAuthenticationException(
                'OIDC provider error: ' . $error,
            );
        }

        $code = $request->query->getString('code');
        $state = $request->query->getString('state');

        if ('' === $code || '' === $state) {
            throw new SsoAuthenticationException(
                'OIDC callback is incomplete.',
            );
        }

        try {
            $loginState = $this->stateManager->consume(
                $request,
                $state,
            );
        } catch (Throwable $exception) {
            throw new SsoAuthenticationException(
                $exception->getMessage(),
                0,
                $exception,
            );
        }

        $redirectUri = $this->router->generate(
            'swoop_de_contao_sso_callback',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        //todo: tokenset ?
        $tokens = $this->oidcClient->exchangeCode(
            $code,
            $redirectUri,
            (string)$loginState['code_verifier'],
        );

        $request->getSession()->set(
            self::ID_TOKEN_SECURITY_ATTRIBUTE,
            $tokens->idToken,
        );

        $request->attributes->set(
            self::ID_TOKEN_SECURITY_ATTRIBUTE,
            $tokens->idToken,
        );

        $this->logger->debug('TokenSet', [
            'access_token' => $tokens->accessToken,
            'id_token' => $tokens->idToken,
            'refresh_token' => $tokens->refreshToken,
        ]);

        $oidcUser = $this->oidcClient->validateUser(
            $tokens,
            (string)$loginState['nonce'],
        );

        $this->logger->debug('Validated User', [
            'subject' => $oidcUser->subject,
            'username' => $oidcUser->username,
            'email' => $oidcUser->email,
            'name' => $oidcUser->name,
        ]);

        $model = $this->provisioner->provision($oidcUser);

        /*
         * Das ID-Token zunächst am aktuellen Request speichern.
         * In onAuthenticationSuccess() wird es an das Security-Token gehängt.
         */
        $request->attributes->set(
            self::ID_TOKEN_SECURITY_ATTRIBUTE,
            $tokens->idToken,
        );

        $targetPath = $loginState['target_path'] ?? null;

        if (
            is_string($targetPath)
            && $this->isValidBackendTarget($targetPath)
        ) {
            $request->getSession()->set(
                self::TARGET_PATH_SESSION_KEY,
                $targetPath,
            );
        }

        return new SelfValidatingPassport(
            new UserBadge(
                (string)$model->username,
                fn() => $this->backendUserProvider->loadUserByIdentifier(
                    (string)$model->username,
                ),
            ),
        );
    }

    private function isValidBackendTarget(string $target): bool {
        /*
         * Externe Weiterleitungen verhindern.
         */
        if (
            str_starts_with($target, 'http://')
            || str_starts_with($target, 'https://')
            || str_starts_with($target, '//')
        ) {
            return false;
        }

        /*
         * Nur lokale absolute Pfade erlauben.
         */
        if (!str_starts_with($target, '/')) {
            return false;
        }

        /*
         * Backend-Prefix dynamisch über die Contao-Route ermitteln.
         * Beispielsweise /admin oder /contao.
         */
        $backendPath = rtrim(
            $this->router->generate('contao_backend'),
            '/',
        );

        return $target === $backendPath
            || str_starts_with(
                $target,
                $backendPath . '/',
            );
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName,
    ): Response {
        $idToken = $request->attributes->get(
            self::ID_TOKEN_SECURITY_ATTRIBUTE,
        );

        if (is_string($idToken) && '' !== $idToken) {
            $token->setAttribute(
                self::ID_TOKEN_SECURITY_ATTRIBUTE,
                $idToken,
            );
        }

        $target = $request
            ->getSession()
            ->remove(self::TARGET_PATH_SESSION_KEY);

        if (!is_string($target) || !$this->isValidBackendTarget($target)) {
            $target = $this->router->generate(
                'contao_backend',
            );
        }

        return new RedirectResponse($target);
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception,
    ): Response {
        $flashBag = $request
            ->getSession()
            ->getBag('flashes');

        if ($flashBag instanceof FlashBagInterface) {
            $flashBag->add(
                'error',
                $exception->getMessageKey(),
            );
        }

        $configuration = $this->configurationProvider->get();

        $localLoginParameter =
            '' !== trim($configuration->localLoginParameter)
                ? trim($configuration->localLoginParameter)
                : 'local';

        $loginUrl = $this->router->generate(
            'contao_backend_login',
            [
                $localLoginParameter => 1,
            ],
        );

        return new RedirectResponse($loginUrl);
    }

    private function getConfiguration(): ?SsoConfigurationModel
    {
        $this->framework->initialize();

        $collection = SsoConfigurationModel::findAll([
            'limit' => 1,
            'order' => 'id ASC',
        ]);

        if (!$collection instanceof Collection) {
            return null;
        }

        return $collection->current();
    }
}