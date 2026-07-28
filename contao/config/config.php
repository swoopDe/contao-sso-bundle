<?php


declare(strict_types=1);

use SwoopDe\ContaoSsoBundle\Model\SsoConfigurationModel;

/*
 * Backend-Modul:
 *
 * System
 * └── OpenID Connect
 */
$GLOBALS['BE_MOD']['system']['swoopde_sso'] = [
    'tables' => [
        'tl_swoopde_sso',
    ],
];

/*
 * Contao-Model für die Konfigurationstabelle registrieren.
 */
$GLOBALS['TL_MODELS']['tl_swoopde_sso'] =
    SsoConfigurationModel::class;