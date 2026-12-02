
<p align="center">
    <picture>
      <img src="_docs/logo/swoop.svg" width="300" alt="Contao Cookiebar"/>
    </picture>
</p>

# swoopde/contao-sso-bundle

🇬🇧 English | [🇩🇪 Deutsch](../../../../../../home/as/Downloads/README.de.md)

## Generic OpenID Connect SSO for Contao

The **Contao SSO Bundle** integrates standards-compliant **OpenID Connect (OIDC)** providers into the Contao backend.

The bundle authenticates users against an external Identity Provider (IdP) while **Contao remains the single source of truth for permissions**.

Supported and tested with **Contao 5.3 and 5.7**.

## Features

- OpenID Connect Authorization Code Flow with PKCE
- OpenID Discovery (`/.well-known/openid-configuration`)
- JWKS signature validation
- Backend authentication only (`tl_user`)
- Automatic backend user provisioning
- Optional linking by OIDC Subject, email or username
- Configurable claim mapping
- Configurable default backend groups
- RP-Initiated Logout
- Local emergency login
- Debug logging with optional credential masking
- Compatible with Keycloak and every standards-compliant OIDC provider

## Security Concept

Authentication is delegated to the Identity Provider.

Authorization always remains inside Contao.

The bundle **never** changes:

- Administrator flag
- Backend groups
- Page mounts
- File mounts
- Themes
- Allowed modules
- Field permissions

This prevents accidental privilege escalation.

## Installation

```bash
composer require swoopde/contao-sso-bundle:^1.0

php vendor/bin/contao-console contao:migrate
php vendor/bin/contao-console cache:clear
```

## Development Installation

```json
{
  "repositories": [{
    "type":"path",
    "url":"../contao-sso-bundle",
    "options":{"symlink":true}
  }]
}
```

```bash
composer require swoopde/contao-sso-bundle:dev-main -W
```

## Configuration

Configure the bundle in the Contao backend.

Typical settings:

- Issuer
- Client ID
- Client Secret
- Scopes
- Claim Mapping
- Auto Create Users
- Link by Email
- Link by Username
- Default Groups
- Debug Logging

## Keycloak

Create a Confidential OpenID Connect Client.

Enable:

- Standard Flow
- Client Authentication

Redirect URI:

```text
https://example.com/contao/sso/callback
```

Post Logout Redirect URI:

```text
https://example.com/contao/login
```

## User Lookup

The bundle searches users in the following order:

1. OIDC Subject
2. Email (optional)
3. Username (optional)
4. Create new backend user (optional)

## Logging

Optional debug logging includes:

- Discovery
- Login
- Callback
- Logout
- Token validation
- Claim mapping
- User lookup
- User creation
- Errors

Sensitive values are masked unless credential logging is enabled.

## Emergency Login

Local backend login remains available:

```text
/contao/login?local=1
```

## Compatibility

- Keycloak
- Authentik
- Microsoft Entra ID
- Okta
- Auth0
- Any standards-compliant OIDC provider

## Roadmap

- Frontend authentication
- Multiple providers
- Event hooks
- Role mapping


---
### 📝 License
**Swoop Attribution License 1.0** (from version 2.0.0) – see [LICENSE.md](LICENSE.md).

Free to use, including commercially. Publicly accessible websites must show an attribution with a link to the [project page](https://swoop.de/contao/sso-bundle-single-sign-on), e.g. in the legal notice. Ready-made snippets are in [ATTRIBUTION.md](ATTRIBUTION.md). Development, test and internal systems are exempt.

Versions prior to 2.0.0 remain licensed under MIT.

Dependencies such as Contao (LGPL-3.0-or-later), Symfony (MIT) and firebase/php-jwt (BSD-3-Clause) are governed by their own licenses.

---
### 🧡 Credits
Developed with love for the Contao community.
Tested with Contao 5.3 LTS and 5.7.

