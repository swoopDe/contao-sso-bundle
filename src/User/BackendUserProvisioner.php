<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\User;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\UserModel;
use SwoopDe\ContaoSsoBundle\Exception\SsoAuthenticationException;
use SwoopDe\ContaoSsoBundle\Oidc\OidcUser;
use SwoopDe\ContaoSsoBundle\Provider\SsoConfigurationProvider;
use SwoopDe\ContaoSsoBundle\Debug\SsoDebugLogger;

final class BackendUserProvisioner {
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly SsoConfigurationProvider $configurationProvider,
        private readonly SsoDebugLogger $logger,
    ) {
    }

    public function provision(OidcUser $oidcUser): UserModel {
        /*
         * Der Callback wird innerhalb der Symfony-Security-Firewall
         * verarbeitet. Contao-Models benötigen deshalb eine explizite
         * Initialisierung des Contao-Frameworks.
         */
        $this->framework->initialize();

        $configuration = $this->configurationProvider->requireEnabled();

        $issuer = rtrim($configuration->issuer, '/');
        $clientId = trim($configuration->clientId);
        $subject = trim($oidcUser->subject);

        $this->logger->debug('Provisioning input', [
            'issuer' => $issuer,
            'client_id' => $clientId,
            'subject' => $subject,

            'incoming_username' => $oidcUser->username,
            'incoming_email' => $oidcUser->email,
            'incoming_name' => $oidcUser->name,

            'link_by_username' => $configuration->linkByUsername,
            'link_by_email' => $configuration->linkByEmail,
            'auto_create_users' => $configuration->autoCreateUsers,
            'update_profile' => $configuration->updateProfile,
        ]);

        if ('' === $subject) {
            throw new SsoAuthenticationException(
                'The OIDC subject is missing.',
            );
        }

        /*
         * Zuerst ausschließlich über die stabile OIDC-Identität suchen.
         *
         * Diese Kombination identifiziert genau einen Benutzer:
         *
         * issuer + client ID + subject
         */
        $user = UserModel::findOneBy(
            [
                'oidcIssuer=?',
                'oidcClientId=?',
                'oidcSubject=?',
            ],
            [
                $issuer,
                $clientId,
                $subject,
            ],
        );
        $this->logger->debug('OIDC identity lookup', [
            'found' => null !== $user,
            'user_id' => $user?->id,
            'username' => $user?->username,
        ]);

        /*
         * Nur beim ersten Login darf optional über die E-Mail-Adresse
         * verknüpft werden.
         */
        if (
            null === $user
            && $configuration->linkByEmail
            && '' !== trim($oidcUser->email)
        ) {
            $candidate = UserModel::findOneBy(
                'email',
                trim($oidcUser->email),
            );

            if (null !== $candidate) {
                $this->assertUserCanBeLinked(
                    $candidate,
                    $issuer,
                    $clientId,
                    $subject,
                );

                $user = $candidate;
            }
        }

        /*
         * Optionaler Fallback über den Benutzernamen.
         *
         * Die Verknüpfung über E-Mail ist normalerweise sicherer und sollte
         * bevorzugt werden.
         */
        if (
            null === $user
            && $configuration->linkByUsername
            && '' !== trim($oidcUser->username)
        ) {
//            $this->logger->debug('OIDC User - vor UserModel::findOneBy', [
//                'oidcUser.username' =>  $oidcUser->username,
//                'configuration->linkByUsername' => $configuration->linkByUsername
//            ]);

            $this->logger->debug('Vor Username-Suche');
            $candidate = UserModel::findOneBy(
                'username',
                trim($oidcUser->username),
            );
            $this->logger->debug('Nach Username-Suche', [
                'candidate' => null !== $candidate,
            ]);

            $this->logger->debug('Nach Username-Suche', [
                'candidate' => null !== $candidate,
            ]);

            if (null !== $candidate) {
                $this->logger->debug('Vor assertUserCanBeLinked', [
                    'candidate_id' => $candidate->id,
                    'candidate_username' => $candidate->username,
                    'stored_oidc_issuer' => (string) ($candidate->oidcIssuer ?? ''),
                    'stored_oidc_client_id' => (string) ($candidate->oidcClientId ?? ''),
                    'stored_oidc_subject' => (string) ($candidate->oidcSubject ?? ''),
                    'incoming_issuer' => $issuer,
                    'incoming_client_id' => $clientId,
                    'incoming_subject' => $subject,
                ]);

                $this->assertUserCanBeLinked(
                    $candidate,
                    $issuer,
                    $clientId,
                    $subject,
                );
                $this->logger->debug('Nach assertUserCanBeLinked');
                $user = $candidate;
            }
        }

        /*
         * Kein Benutzer gefunden und automatische Anlage deaktiviert.
         */
        if (
            null === $user
            && !$configuration->autoCreateUsers
        ) {
            throw new SsoAuthenticationException(
                sprintf(
                    'No Contao backend user is linked to the OIDC identity "%s".',
                    $oidcUser->username,
                ),
            );
        }

        if (null === $user) {
            $user = $this->createUser(
                $oidcUser,
                $configuration->defaultGroups,
            );
        } else {
            /*
             * Auch bei einer bereits gefundenen exakten Verknüpfung noch
             * einmal sicherstellen, dass keine widersprüchlichen Daten
             * vorliegen.
             */
            $this->assertUserCanBeLinked(
                $user,
                $issuer,
                $clientId,
                $subject,
            );

            if ($configuration->updateProfile) {
                $this->updateProfile(
                    $user,
                    $oidcUser,
                );
            }
        }

        if ((bool)$user->disable) {
            throw new SsoAuthenticationException(
                sprintf(
                    'The Contao backend user "%s" is disabled.',
                    (string)$user->username,
                ),
            );
        }

        /*
         * Die feste OIDC-Verknüpfung speichern.
         *
         * Nach dem ersten erfolgreichen Login wird nicht mehr über E-Mail
         * oder Benutzername gesucht, sondern über diese drei Werte.
         */
        $user->oidcIssuer = $issuer;
        $user->oidcClientId = $clientId;
        $user->oidcSubject = $subject;
        $user->oidcLastLogin = time();
        $user->tstamp = time();
        $user->save();
        return $user;
    }

    private function assertUserCanBeLinked(
        UserModel $user,
        string $issuer,
        string $clientId,
        string $subject,
    ): void {
        $storedIssuer = trim(
            (string) ($user->oidcIssuer ?? ''),
        );

        $storedClientId = trim(
            (string) ($user->oidcClientId ?? ''),
        );

        $storedSubject = trim(
            (string) ($user->oidcSubject ?? ''),
        );

        /*
         * Noch vollständig unverknüpfter Benutzer: Verknüpfung zulassen.
         */
        if (
            '' === $storedIssuer
            && '' === $storedClientId
            && '' === $storedSubject
        ) {
            return;
        }

        /*
         * Teilweise gespeicherte Zuordnungen gelten als inkonsistent und
         * werden nicht automatisch überschrieben.
         */
        if (
            '' === $storedIssuer
            || '' === $storedClientId
            || '' === $storedSubject
        ) {
            throw new SsoAuthenticationException(
                sprintf(
                    'The Contao backend user "%s" has an incomplete OIDC identity assignment.',
                    (string)$user->username,
                ),
            );
        }

        if (
            $storedIssuer !== $issuer
            || $storedClientId !== $clientId
            || $storedSubject !== $subject
        ) {
            throw new SsoAuthenticationException(
                sprintf(
                    'The Contao backend user "%s" is already linked to another OIDC identity.',
                    (string)$user->username,
                ),
            );
        }
    }

    /**
     * @param list<int> $defaultGroups
     */
    private function createUser(
        OidcUser $oidcUser,
        array $defaultGroups,
    ): UserModel {
        $username = trim($oidcUser->username);
        $email = trim($oidcUser->email);
        $name = trim($oidcUser->name);

        if ('' === $email) {
            throw new SsoAuthenticationException(
                'A Contao backend user cannot be created because the OIDC email claim is missing.',
            );
        }

        if ('' === $username) {
            $localPart = strstr(
                $email,
                '@',
                true,
            );

            $username = false !== $localPart && '' !== $localPart
                ? $localPart
                : $email;
        }

        /*
         * Ein vorhandener Benutzername darf nicht durch automatische
         * Provisionierung überschrieben werden.
         */
        if (null !== UserModel::findOneBy('username', $username)) {
            throw new SsoAuthenticationException(
                sprintf(
                    'The Contao backend username "%s" already exists but is not linked to this OIDC identity.',
                    $username,
                ),
            );
        }

        /*
         * Dasselbe gilt für die E-Mail-Adresse. Normalerweise wäre dieser
         * Benutzer bereits über linkByEmail gefunden worden. Ist diese
         * Option deaktiviert, darf kein zweiter Benutzer mit gleicher
         * E-Mail-Adresse angelegt werden.
         */
        if (null !== UserModel::findOneBy('email', $email)) {
            throw new SsoAuthenticationException(
                sprintf(
                    'A Contao backend user with the email address "%s" already exists but is not linked to this OIDC identity.',
                    $email,
                ),
            );
        }

        $user = new UserModel();

        $user->tstamp = time();
        $user->dateAdded = time();

        $user->username = $username;
        $user->name = '' !== $name
            ? $name
            : $username;

        $user->email = $email;

        /*
         * Aktuell fest gesetzt. Später kann dafür optional ein Feld in
         * tl_swoopde_sso ergänzt werden.
         */
        $user->language = 'de';
        $user->backendTheme = 'flexible';

        $user->showHelp = true;
        $user->thumbnails = true;
        $user->useRTE = true;
        $user->useCE = true;

        /*
         * Automatisch angelegte Benutzer erhalten niemals Administratorrechte.
         */
        $user->admin = false;
        $user->disable = false;
        $user->inherit = 'group';

        $groups = array_values(
            array_unique(
                array_filter(
                    array_map(
                        'intval',
                        $defaultGroups,
                    ),
                    static fn(int $groupId): bool => $groupId > 0,
                ),
            ),
        );

        $user->groups = serialize($groups);

        /*
         * Ein zufälliges lokales Passwort verhindert eine Anmeldung mit
         * einem bekannten Passwort. Der Benutzer meldet sich über OIDC an.
         */
        $user->password = password_hash(
            bin2hex(random_bytes(32)),
            PASSWORD_DEFAULT,
        );

        return $user;
    }

    private function updateProfile(
        UserModel $user,
        OidcUser $oidcUser,
    ): void {
        $email = trim($oidcUser->email);
        $name = trim($oidcUser->name);

        if (
            '' !== $email
            && $email !== (string)$user->email
        ) {
            $existingUser = UserModel::findOneBy(
                'email',
                $email,
            );

            if (
                null !== $existingUser
                && (int)$existingUser->id !== (int)$user->id
            ) {
                throw new SsoAuthenticationException(
                    sprintf(
                        'The OIDC email address "%s" is already used by another Contao backend user.',
                        $email,
                    ),
                );
            }

            $user->email = $email;
        }

        if ('' !== $name) {
            $user->name = $name;
        }

        /*
         * Der Contao-Benutzername wird bewusst nicht automatisch geändert.
         * Er kann in Contao unabhängig vom OIDC preferred_username bleiben.
         */
    }
}