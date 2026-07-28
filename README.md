# swoopde/contao-sso-bundle

Generic OpenID Connect SSO for the Contao 5.3+ backend.
Testet under 5.3 and 5.7

The identity provider authenticates the person. Contao remains authoritative for backend permissions, groups, page mounts, file mounts and administrator status.

## Features

- OpenID Connect Authorization Code Flow with PKCE
- Discovery and JWKS validation
- Backend users only (`tl_user`)
- Finds users by stable OIDC `sub`, then optionally by email or username
- Optional just-in-time creation of missing backend users
- Existing permissions and administrator status are never synchronized or overwritten
- Local emergency login through `/contao/login?local=1`
- OIDC single logout when supported by the provider
- Compatible with Keycloak and other standards-compliant OIDC providers

## Installation

```bash
composer require swoopde/contao-sso-bundle:^1.0
#or
composer require swoopde/contao-sso-bundle:dev-main
php vendor/bin/contao-console contao:migrate
php vendor/bin/contao-console cache:clear
```

```bash
## im Projekt config/config.yaml

#swoop_de_contao_sso:
#  issuer: '%env(OIDC_ISSUER)%'
#  client_id: '%env(OIDC_CLIENT_ID)%'
#  client_secret: '%env(OIDC_CLIENT_SECRET)%'
#
#  enabled: true
#  auto_redirect: true
#
#  auto_create_users: true
#  link_by_email: true
#  link_by_username: true
#
#  update_profile: true
#
#  default_groups: []
#
#  claims:
#    subject: sub
#    username: preferred_username
#    email: email
#    name: name
```

```bash
## im Projekt .env.local
OIDC_ISSUER=https://DOMAIN/realms/DEIN_REALM
#unter #realm (swoop) clinet anlegen, wenn nicht vorhanden
OIDC_CLIENT_ID=DEINE_CLIENT_ID
OIDC_CLIENT_SECRET=DEIN_SECRET
```

For a local path repository during development:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "/var/www/bundles/contao-sso-bundle",
      "options": {"symlink": true}
    }
  ],
  "require": {
    "swoopde/contao-sso-bundle": "dev-main"
  }
}
```

Then run:

```bash
composer require swoopde/contao-sso-bundle:dev-main -W
```

## Configuration

The registered Symfony configuration namespace is **`swoop_de_contao_sso`**.

`config/config.yaml`:

```yaml
swoop_de_contao_sso:
    issuer: '%env(OIDC_ISSUER)%'
    client_id: '%env(OIDC_CLIENT_ID)%'
    client_secret: '%env(OIDC_CLIENT_SECRET)%'

    enabled: true
    auto_redirect: true

    auto_create_users: true
    link_by_email: true
    link_by_username: false
    update_profile: true

    # Applied only while a new tl_user record is created.
    default_groups: []
```

`.env.local` for Keycloak:

```dotenv
OIDC_ISSUER=https://login.swoop.de/realms/YOUR_REALM
OIDC_CLIENT_ID=contao-backend
OIDC_CLIENT_SECRET=YOUR_CLIENT_SECRET
```

The issuer is the complete realm URL, not only `https://login.swoop.de`.

## Keycloak client

Create an OpenID Connect confidential client.

- Client authentication: enabled
- Standard flow: enabled
- Implicit flow: disabled
- Direct access grants: disabled

Valid redirect URI:

```text
https://YOUR-CONTAO-DOMAIN/contao/sso/callback
```

Valid post logout redirect URI:

```text
https://YOUR-CONTAO-DOMAIN/contao/login
```

## User provisioning

At login the bundle searches in this order:

1. `tl_user.oidcSubject`
2. email, when `link_by_email` is enabled
3. username, when `link_by_username` is enabled
4. create a non-admin user, when `auto_create_users` is enabled

A newly created user is never an administrator. Make the user an administrator in Contao after the first login. The bundle never modifies the following data on existing users:

- `admin`
- `groups`
- `inherit`
- page mounts
- file mounts
- allowed modules
- themes
- field permissions

## Login and logout

Normal backend login:

```text
/contao/login
```

Local emergency login:

```text
/contao/login?local=1
```

Explicit SSO login:

```text
/contao/sso/login
```

SSO logout:

```text
/contao/sso/logout
```

## Security notes

- Keep at least one tested local administrator account.
- Protect the emergency login at the reverse proxy when appropriate.
- Do not automatically grant administrator rights based on remote claims.
- Use HTTPS for Contao and the identity provider.
- Store the client secret only in environment variables or a secret manager.

## Development

```bash
composer install
composer test
composer analyse
composer cs
```

## License

LGPL-3.0-or-later.
