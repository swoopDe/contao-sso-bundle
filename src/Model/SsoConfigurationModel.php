<?php


declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Model;

use Contao\Model;

/**
 * @property int    $id
 * @property int    $tstamp
 * @property bool   $enabled
 * @property string $issuer
 * @property string $clientId
 * @property string $clientSecret
 * @property string $scopes
 * @property bool   $autoRedirect
 * @property string $localLoginParameter
 * @property bool   $autoCreateUsers
 * @property bool   $linkByEmail
 * @property bool   $linkByUsername
 * @property bool   $updateProfile
 * @property string $defaultGroups
 * @property string $claimSubject
 * @property string $claimUsername
 * @property string $claimEmail
 * @property string $claimName
 * @property bool   $debugEnabled
 * @property bool   $debugCredentials
 * @property string $debugLogFile
 */
final class SsoConfigurationModel extends Model {
    protected static $strTable = 'tl_swoopde_sso';

    public function mayLogCredentials(): bool {
        return $this->isDebugEnabled()
            && (bool)$this->debugCredentials;
    }

    public function isDebugEnabled(): bool {
        return (bool)$this->debugEnabled;
    }

    public function getDebugLogFile(): string {
        $path = trim((string)$this->debugLogFile);

        if ('' === $path) {
            return 'var/log/oidc.log';
        }

        return $path;
    }
}