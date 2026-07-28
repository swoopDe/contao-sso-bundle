<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_swoopde_sso']['provider_legend'] =
    'OpenID-Connect-Provider';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['login_legend'] =
    'Anmeldung';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['provisioning_legend'] =
    'Contao-Backend-Benutzer';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claims_legend'] =
    'OIDC-Claims';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['enabled'] = [
    'SSO aktivieren',
    'OpenID-Connect-Anmeldung für das Contao-Backend aktivieren.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['issuer'] = [
    'Issuer',
    'Vollständige Issuer-URL, z. B. https://DEINE-DOMAIN/realms/DEIN-REALM. (Diese muss zuvor angelegt worden sein.)',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['clientId'] = [
    'Client-ID',
    'Die Client-ID der Contao-Anwendung im OpenID-Connect-Provider.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['clientSecret'] = [
    'Client-Secret',
    'Das Client-Secret wird verschlüsselt gespeichert. Lassen Sie das Feld leer, um das vorhandene Secret beizubehalten.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['scopes'] = [
    'Scopes',
    'Leerzeichengetrennte OIDC-Scopes, z. B. openid profile email.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['autoRedirect'] = [
    'Automatisch zu SSO weiterleiten',
    'Die normale Contao-Backend-Anmeldeseite automatisch zum OIDC-Provider weiterleiten.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['localLoginParameter'] = [
    'Parameter für lokalen Login',
    'Query-Parameter zum Öffnen der normalen Contao-Anmeldung, z. B. local für ?local=1.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['autoCreateUsers'] = [
    'Backend-Benutzer automatisch anlegen',
    'Fehlende Contao-Backend-Benutzer beim ersten erfolgreichen OIDC-Login automatisch anlegen.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['linkByEmail'] = [
    'Über E-Mail-Adresse verknüpfen',
    'Eine noch nicht verknüpfte OIDC-Identität beim ersten Login mit einem vorhandenen Contao-Benutzer gleicher E-Mail-Adresse verbinden.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['linkByUsername'] = [
    'Über Benutzernamen verknüpfen',
    'Eine noch nicht verknüpfte OIDC-Identität beim ersten Login mit einem vorhandenen Contao-Benutzer gleichen Benutzernamens verbinden.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['updateProfile'] = [
    'Profildaten aktualisieren',
    'Name und E-Mail-Adresse bei einer erfolgreichen SSO-Anmeldung aktualisieren. Rechte und Gruppen werden nicht verändert.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['defaultGroups'] = [
    'Standard-Benutzergruppen',
    'Diese Gruppen werden ausschließlich bei der automatischen Erstanlage eines Backend-Benutzers gesetzt.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimSubject'] = [
    'Subject-Claim',
    'Claim mit der eindeutigen Benutzerkennung. Standard: sub.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimUsername'] = [
    'Benutzername-Claim',
    'Claim mit dem Benutzernamen. Standard: preferred_username.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimEmail'] = [
    'E-Mail-Claim',
    'Claim mit der E-Mail-Adresse. Standard: email.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['claimName'] = [
    'Namens-Claim',
    'Claim mit dem vollständigen Namen. Standard: name.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debug_legend'] =
    'Debug und Protokollierung';

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugEnabled'] = [
    'Debug aktivieren',
    'Aktiviert die ausführliche Protokollierung der OIDC- und SSO-Abläufe. Zugangsdaten, Tokens und andere sensible Werte werden standardmäßig maskiert.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugCredentials'] = [
    'Credentials protokollieren',
    'Protokolliert zusätzlich sensible Werte wie Client Secret, Authorization Code, Access Token, ID Token und Refresh Token unmaskiert. Diese Option sollte nur kurzfristig zur Fehlersuche aktiviert werden.',
];

$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugLogFile'] = [
    'Debug-Logdatei',
    'Pfad zur OIDC-Logdatei. Relative Pfade werden vom Projektverzeichnis aus aufgelöst, zum Beispiel „var/log/oidc.log“. Ein absoluter Pfad wie „/var/log/contao/oidc.log“ ist ebenfalls möglich.',
];