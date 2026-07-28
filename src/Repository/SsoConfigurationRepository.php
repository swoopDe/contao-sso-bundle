<?php


declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Repository;

use Doctrine\DBAL\Connection;
use SwoopDe\ContaoSsoBundle\Data\SsoConfiguration;
use SwoopDe\ContaoSsoBundle\Security\SecretCipher;
use Throwable;
use function in_array;
use function is_array;
use function is_resource;
use function is_string;

final class SsoConfigurationRepository {
    private const TABLE = 'tl_swoopde_sso';

    public function __construct(
        private readonly Connection $connection,
        private readonly SecretCipher $secretCipher,
    ) {
    }

    public function find(): SsoConfiguration {
        if (!$this->tableExists()) {
            return SsoConfiguration::disabled();
        }

        $row = $this->connection->fetchAssociative(
            <<<'SQL'
                SELECT
                    enabled,
                    issuer,
                    clientId,
                    clientSecret,
                    scopes,
                    autoRedirect,
                    localLoginParameter,
                    autoCreateUsers,
                    linkByEmail,
                    linkByUsername,
                    updateProfile,
                    defaultGroups,
                    claimSubject,
                    claimUsername,
                    claimEmail,
                    claimName
                FROM tl_swoopde_sso
                ORDER BY id ASC
                LIMIT 1
                SQL,
        );

        if (false === $row) {
            return SsoConfiguration::disabled();
        }

        return new SsoConfiguration(
            enabled: (bool)$row['enabled'],
            issuer: rtrim(
                trim((string)$row['issuer']),
                '/',
            ),
            clientId: trim(
                (string)$row['clientId'],
            ),
            clientSecret: $this->secretCipher->decrypt(
                isset($row['clientSecret'])
                    ? (string)$row['clientSecret']
                    : null,
            ),
            scopes: $this->parseScopes(
                (string)$row['scopes'],
            ),
            autoRedirect: (bool)$row['autoRedirect'],
            localLoginParameter: trim((string)$row['localLoginParameter'])
                ?: 'local',
            autoCreateUsers: (bool)$row['autoCreateUsers'],
            linkByEmail: (bool)$row['linkByEmail'],
            linkByUsername: (bool)$row['linkByUsername'],
            updateProfile: (bool)$row['updateProfile'],
            defaultGroups: $this->parseGroups(
                $row['defaultGroups'],
            ),
            claims: [
                'subject' =>
                    trim((string)$row['claimSubject'])
                        ?: 'sub',

                'username' =>
                    trim((string)$row['claimUsername'])
                        ?: 'preferred_username',

                'email' =>
                    trim((string)$row['claimEmail'])
                        ?: 'email',

                'name' =>
                    trim((string)$row['claimName'])
                        ?: 'name',
            ],
        );
    }

    private function tableExists(): bool {
        try {
            return $this->connection
                ->createSchemaManager()
                ->tablesExist([self::TABLE]);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function parseScopes(string $scopes): array {
        $values = preg_split(
            '/\s+/',
            trim($scopes),
        );

        if (!is_array($values)) {
            return ['openid'];
        }

        $values = array_values(
            array_unique(
                array_filter(
                    array_map(
                        static fn(string $value): string => trim($value),
                        $values,
                    ),
                ),
            ),
        );

        if (!in_array('openid', $values, true)) {
            array_unshift($values, 'openid');
        }

        return $values;
    }

    /**
     * @return list<int>
     */
    private function parseGroups(mixed $value): array {
        if (
            null === $value
            || '' === $value
        ) {
            return [];
        }

        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        if (!is_string($value)) {
            return [];
        }

        $groups = @unserialize(
            $value,
            [
                'allowed_classes' => false,
            ],
        );

        if (!is_array($groups)) {
            return [];
        }

        return array_values(
            array_unique(
                array_map(
                    'intval',
                    $groups,
                ),
            ),
        );
    }

    public function findEncryptedSecret(int $id): string {
        if (!$this->tableExists()) {
            return '';
        }

        $value = $this->connection->fetchOne(
            'SELECT clientSecret FROM tl_swoopde_sso WHERE id = ?',
            [$id],
        );

        return false === $value
            ? ''
            : (string)$value;
    }

    public function count(): int {
        if (!$this->tableExists()) {
            return 0;
        }

        return (int)$this->connection->fetchOne(
            'SELECT COUNT(*) FROM tl_swoopde_sso',
        );
    }

    public function firstId(): ?int {
        if (!$this->tableExists()) {
            return null;
        }

        $id = $this->connection->fetchOne(
            'SELECT id FROM tl_swoopde_sso ORDER BY id ASC LIMIT 1',
        );

        if (false === $id) {
            return null;
        }

        return (int)$id;
    }

    public function createDefault(): int {
        $this->connection->insert(
            self::TABLE,
            [
                'tstamp' => time(),
                'enabled' => 0,
                'issuer' => '',
                'clientId' => '',
                'clientSecret' => null,
                'scopes' => 'openid profile email',
                'autoRedirect' => 1,
                'localLoginParameter' => 'local',
                'autoCreateUsers' => 0,
                'linkByEmail' => 1,
                'linkByUsername' => 0,
                'updateProfile' => 1,
                'defaultGroups' => null,
                'claimSubject' => 'sub',
                'claimUsername' => 'preferred_username',
                'claimEmail' => 'email',
                'claimName' => 'name',
            ],
        );

        return (int)$this->connection->lastInsertId();
    }
}