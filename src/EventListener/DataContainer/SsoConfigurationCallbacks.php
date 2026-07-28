<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\EventListener\DataContainer;

use Contao\CoreBundle\Exception\ResponseException;
use Contao\DataContainer;
use Contao\Input;
use Exception;
use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use SwoopDe\ContaoSsoBundle\Repository\SsoConfigurationRepository;
use SwoopDe\ContaoSsoBundle\Security\SecretCipher;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Contao\Message;

final class SsoConfigurationCallbacks {
    public function __construct(
        private readonly SsoConfigurationRepository $repository,
        private readonly SsoConfigurationProvider $provider,
        private readonly SecretCipher $secretCipher,
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    /**
     * Sorgt dafür, dass genau ein Konfigurationsdatensatz existiert
     * und öffnet ihn direkt im Bearbeitungsmodus.
     */
    public function ensureConfigurationRecord(
        ?DataContainer $dataContainer = null,
    ): void {
        $action = Input::get('act');

        /*
         * Bei einem bereits aktiven Bearbeitungs- oder Anzeigevorgang
         * darf keine weitere Weiterleitung erfolgen.
         */
        if (
            is_string($action)
            && in_array(
                $action,
                [
                    'edit',
                    'show',
                ],
                true,
            )
        ) {
            return;
        }

        $id = $this->repository->firstId();

        if (null === $id) {
            $id = $this->repository->createDefault();
        }

        /*
         * Der Backend-Prefix wird dynamisch berücksichtigt:
         *
         * /admin
         * /contao
         * oder ein anderer konfigurierter Prefix.
         */
        $url = $this->router->generate(
            'contao_backend',
            [
                'do' => 'swoopde_sso',
                'act' => 'edit',
                'id' => $id,
            ],
        );

        throw new ResponseException(
            new RedirectResponse($url),
        );
    }

    /**
     * Validiert den Issuer nur, wenn SSO aktiviert wird.
     */
    public function validateIssuer(
        mixed $value,
        ?DataContainer $dataContainer = null,
    ): string {
        $value = is_string($value)
            ? trim($value)
            : '';

        if (!$this->isSsoEnabled()) {
            return $value;
        }

        if ('' === $value) {
            throw new Exception(
                'Bitte geben Sie einen OIDC-Issuer an.',
            );
        }

        if (false === filter_var($value, FILTER_VALIDATE_URL)) {
            throw new Exception(
                'Bitte geben Sie eine gültige Issuer-URL an.',
            );
        }

        return rtrim($value, '/');
    }

    /**
     * Ermittelt den neuen Checkbox-Wert aus dem aktuellen POST-Request.
     */
    private function isSsoEnabled(): bool {
        return '1' === (string)Input::post('enabled');
    }

    /**
     * Validiert die Client-ID nur, wenn SSO aktiviert wird.
     */
    public function validateClientId(
        mixed $value,
        ?DataContainer $dataContainer = null,
    ): string {
        $value = is_string($value)
            ? trim($value)
            : '';

        if (!$this->isSsoEnabled()) {
            return $value;
        }

        if ('' === $value) {
            throw new Exception(
                'Bitte geben Sie eine OIDC-Client-ID an.',
            );
        }

        return $value;
    }

    /**
     * Verhindert, dass das verschlüsselte Client-Secret im Backendformular
     * angezeigt wird.
     */
    public function hideStoredClientSecret(
        mixed $value,
        ?DataContainer $dataContainer = null,
    ): string {
        return '';
    }

    /**
     * Verschlüsselt ein neues Client-Secret.
     *
     * Bei leerem Passwortfeld bleibt das vorhandene Secret bestehen.
     * Ist SSO deaktiviert und noch kein Secret vorhanden, darf leer
     * gespeichert werden.
     */
    public function encryptClientSecret(
        mixed $value,
        ?DataContainer $dataContainer = null,
    ): string {
        /*
         * Secret nicht trimmen.
         */
        $value = is_string($value)
            ? $value
            : '';

        $id = $this->resolveRecordId($dataContainer);

        $existingSecret = '';

        if (null !== $id) {
            $existingSecret = $this->repository->findEncryptedSecret($id);
        }

        /*
         * Das Passwortfeld ist im Formular immer leer, weil das bestehende
         * Secret absichtlich nicht angezeigt wird.
         *
         * Ist bereits ein verschlüsseltes Secret gespeichert, wird dieses
         * unverändert übernommen – auch wenn SSO gerade aktiviert wird.
         */
        if ('' === $value && '' !== $existingSecret) {
            return $existingSecret;
        }

        /*
         * Kein vorhandenes Secret und SSO ist deaktiviert:
         * Leerer Wert ist erlaubt.
         */
        if ('' === $value && !$this->isSsoEnabled()) {
            return '';
        }

        /*
         * SSO wird aktiviert, aber es existiert noch kein Secret.
         */
        if ('' === $value) {
            throw new Exception(
                'Bitte geben Sie ein OIDC-Client-Secret an.',
            );
        }

        if ($this->secretCipher->isEncrypted($value)) {
            return $value;
        }

        $encryptedSecret = $this->secretCipher->encrypt($value);

        Message::addConfirmation(
            'Das OIDC-Client-Secret wurde erfolgreich aktualisiert.',
        );

        return $encryptedSecret;
    }

    /**
     * Ermittelt die ID des aktuell bearbeiteten Datensatzes.
     */
    private function resolveRecordId(
        ?DataContainer $dataContainer,
    ): ?int {
        if (
            null !== $dataContainer
            && null !== $dataContainer->id
            && is_numeric($dataContainer->id)
        ) {
            return (int)$dataContainer->id;
        }

        $id = Input::get('id');

        if (is_numeric($id)) {
            return (int)$id;
        }

        /*
         * Fallback für den Single-Record-Modus.
         */
        return $this->repository->firstId();
    }

    /**
     * Normalisiert die Scopes und stellt sicher, dass openid enthalten ist.
     */
    public function normalizeScopes(
        mixed $value,
        ?DataContainer $dataContainer = null,
    ): string {
        $value = is_string($value)
            ? trim($value)
            : '';

        if ('' === $value) {
            return 'openid profile email';
        }

        $scopes = preg_split(
            '/\s+/',
            $value,
        );

        if (!is_array($scopes)) {
            return 'openid profile email';
        }

        $scopes = array_values(
            array_unique(
                array_filter(
                    array_map(
                        static fn(string $scope): string => trim($scope),
                        $scopes,
                    ),
                    static fn(string $scope): bool => '' !== $scope,
                ),
            ),
        );

        if (!in_array('openid', $scopes, true)) {
            array_unshift($scopes, 'openid');
        }

        return implode(' ', $scopes);
    }

    /**
     * Löscht den gecachten Konfigurationsdatensatz nach dem Speichern.
     */
    public function clearConfigurationCache(
        ?DataContainer $dataContainer = null,
    ): void {
        $this->provider->clearCache();
    }
}