<p align="center">
    <picture>
      <img src="_docs/logo/swoop.svg" width="300" alt="Contao Cookiebar"/>
    </picture>
</p>

# swoopde/contao-sso-bundle

🇩🇪 Deutsch | [🇬🇧 English](README.md)

## Generisches OpenID Connect SSO für Contao

Das **Contao SSO Bundle** integriert standardkonforme **OpenID Connect (OIDC)**-Provider in das Contao-Backend.

Die Authentifizierung erfolgt über einen externen Identity Provider. **Contao bleibt weiterhin für alle Berechtigungen verantwortlich.**

Getestet mit **Contao 5.3 und 5.7**.

## Funktionen

- OpenID Connect Authorization Code Flow mit PKCE
- OpenID Discovery
- JWKS-Signaturprüfung
- Backend-Authentifizierung (`tl_user`)
- Automatische Benutzeranlage
- Benutzerzuordnung über Subject, E-Mail oder Benutzername
- Frei konfigurierbares Claim-Mapping
- Standardgruppen für neue Benutzer
- RP-Initiated Logout
- Lokaler Notfall-Login
- Debug-Logging mit Maskierung sensibler Daten
- Kompatibel mit Keycloak und allen standardkonformen OIDC-Providern

## Sicherheitskonzept

Die Authentifizierung übernimmt der Identity Provider.

Die Autorisierung verbleibt vollständig in Contao.

Folgende Daten werden **niemals automatisch geändert**:

- Administratorstatus
- Gruppen
- Seitenmounts
- Dateimounts
- Themes
- Berechtigungen
- Erlaubte Module

## Installation

```bash
composer require swoopde/contao-sso-bundle:^1.0

php vendor/bin/contao-console contao:migrate
php vendor/bin/contao-console cache:clear
```

## Benutzerzuordnung

Reihenfolge:

1. OIDC Subject
2. E-Mail (optional)
3. Benutzername (optional)
4. Benutzer automatisch anlegen

## Logging

Optional werden protokolliert:

- Discovery
- Login
- Callback
- Logout
- Tokenvalidierung
- Claim-Mapping
- Benutzerzuordnung
- Benutzeranlage
- Fehler

Sensible Daten werden standardmäßig maskiert.

## Notfall-Login

```text
/contao/login?local=1
```

## Kompatibilität

- Keycloak
- Authentik
- Microsoft Entra ID
- Okta
- Auth0
- Alle standardkonformen OIDC-Provider

## Roadmap

- Frontend-Login
- Mehrere Provider
- Event-Hooks
- Rollen-Mapping

---
### 📝 Lizenz
**Swoop Attribution License 1.0** (ab Version 2.0.0) – siehe [LICENSE.md](LICENSE.md).

Die Nutzung ist kostenlos, auch gewerblich. Auf öffentlich erreichbaren Websites ist eine Namensnennung mit Link auf die [Projektseite](https://swoop.de/contao/sso-bundle-single-sign-on) Pflicht, z. B. im Impressum. Fertige Textbausteine stehen in [ATTRIBUTION.md](ATTRIBUTION.md). Entwicklungs-, Test- und interne Systeme sind ausgenommen.

Versionen vor 2.0.0 bleiben unter der MIT-Lizenz.

Abhängigkeiten wie Contao (LGPL-3.0-or-later), Symfony (MIT) und firebase/php-jwt (BSD-3-Clause) unterliegen ihren eigenen Lizenzen.

---
### 🧡 Credits
Developed with love for the Contao community.
Tested with Contao 5.3 LTS and 5.7.
