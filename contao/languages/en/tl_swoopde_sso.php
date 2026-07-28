<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_swoopde_sso']['provider_legend'] =
    'OpenID Connect provider';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['login_legend'] =
    'Login';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['provisioning_legend'] =
    'Contao back end users';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claims_legend'] =
    'OIDC claims';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['enabled'] = [
    'Enable SSO',
    'Enable OpenID Connect authentication for the Contao back end.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['issuer'] = [
    'Issuer',
    'Full issuer URL, e.g. https://DEINE-DOMAIN/realms/DEIN-REALM (Must be created before)',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['clientId'] = [
    'Client ID',
    'The client ID of the Contao application.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['clientSecret'] = [
    'Client secret',
    'The client secret is stored encrypted. Leave this field empty to preserve the existing secret.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['scopes'] = [
    'Scopes',
    'Space-separated OIDC scopes, e.g. openid profile email.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['autoRedirect'] = [
    'Automatically redirect to SSO',
    'Automatically redirect the regular Contao back end login to the OIDC provider.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['localLoginParameter'] = [
    'Local login parameter',
    'Query parameter for the regular Contao login, e.g. local for ?local=1.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['autoCreateUsers'] = [
    'Automatically create users',
    'Automatically create missing Contao back end users after a successful OIDC login.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['linkByEmail'] = [
    'Link by email address',
    'Link an unassigned OIDC identity to an existing Contao user with the same email address.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['linkByUsername'] = [
    'Link by username',
    'Link an unassigned OIDC identity to an existing Contao user with the same username.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['updateProfile'] = [
    'Update profile',
    'Update name and email after login. Permissions and groups are not modified.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['defaultGroups'] = [
    'Default user groups',
    'These groups are assigned only when a new Contao back end user is created.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimSubject'] = [
    'Subject claim',
    'Claim containing the unique user identifier. Default: sub.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimUsername'] = [
    'Username claim',
    'Claim containing the username. Default: preferred_username.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimEmail'] = [
    'Email claim',
    'Claim containing the email address. Default: email.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimName'] = [
    'Name claim',
    'Claim containing the full name. Default: name.',
];


$GLOBALS['TL_LANG']['tl_swoopde_sso']['debug_legend'] =
    'Debugging and logging';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugEnabled'] = [
    'Enable debugging',
    'Enables detailed logging of OIDC and SSO operations. Credentials, tokens and other sensitive values are masked by default.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugCredentials'] = [
    'Log credentials',
    'Additionally logs sensitive values such as the client secret, authorization code, access token, ID token and refresh token without masking. Enable this option only temporarily.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugLogFile'] = [
    'Debug log file',
    'Path to the OIDC log file. Relative paths are resolved from the project directory. Absolute paths are also supported.',
];