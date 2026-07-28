<?php


declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Model;

use Contao\Model;

/**
 * @property int $id
 * @property int $tstamp
 * @property bool $enabled
 * @property string $issuer
 * @property string $clientId
 * @property string $clientSecret
 * @property string $scopes
 * @property bool $autoRedirect
 * @property string $localLoginParameter
 * @property bool $autoCreateUsers
 * @property bool $linkByEmail
 * @property bool $linkByUsername
 * @property bool $updateProfile
 * @property string $defaultGroups
 * @property string $claimSubject
 * @property string $claimUsername
 * @property string $claimEmail
 * @property string $claimName
 */
final class SsoConfigurationModel extends Model
{
    protected static $strTable = 'tl_swoopde_sso';
}