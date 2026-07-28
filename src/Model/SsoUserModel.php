<?php
declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Model;
use Contao\UserModel;

/**
 * @property string|null     $oidcIssuer
 * @property string|null     $oidcClientId
 * @property string|null     $oidcSubject
 * @property int|string|null $oidcLastLogin
 *
 * @method static SsoUserModel|null findOneBy(mixed $column, mixed $value, array<string, mixed> $options = [])
 * @method static SsoUserModel|null findByPk(mixed $id, array<string, mixed> $options = [])
 */
final class SsoUserModel extends UserModel {
    protected static $strTable = 'tl_user';
}