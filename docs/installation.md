# Installation

```bash
composer require blackcube/dboard
```

## Requirements

- PHP 8.2+

Optional:

- `blackcube/ssr` — required for SSR route options in Type admin forms

## Configuration

The package uses `config-plugin` for automatic Yii3 registration:

| Config file | Environment | Content |
|---|---|---|
| `config/common/params.php` | All | Package parameters |
| `config/common/di/*.php` | All | DI container definitions (dboard, oauth2) |
| `config/common/bootstrap.php` | All | `@dboard` alias registration |
| `config/web/params.php` | Web | Empty (no web parameters) |
| `config/console/params.php` | Console | Console commands |
| `config/routes.php` | Web | Route definitions |

### Parameters

```php
'blackcube/dboard' => [
    'debug' => true,
    'routePrefix' => '/dboard',          // route namespace
    'rbacClasses' => [Rbac::class],       // classes defining RBAC items
    'modules' => [],                      // classes of the modules (see addons.md)
    'adminTemplatesAlias' => null,        // Yii alias for custom admin views
    'oauth2' => [
        'issuer' => 'dboard',
        'rsPublicKey' => '',              // path to RS* public key
        'rsPrivateKey' => '',             // path to RS* private key
        'hsKey' => '',                    // shared secret, HS* algorithms only
        'algorithm' => 'RS256',
        'temporaryPath' => null,          // temporary directory, defaults to the system one
    ],
],
```

The passkeys are configured in the `blackcube/webauthn` params (relying party, timeout, lifetime of the challenges),
see [webauthn.md](webauthn.md#configuration). Their challenges are kept in the cache of the application, in the session when it has none.

### DI bindings

| Service | Purpose |
|---|---|
| `CypherKey` (`oauth2`) | JWT signing from `oauth2` config: with `RS*` the two paths are read when a token is signed and the pair is generated on first use when it is missing, with `HS*` the `hsKey` secret is used as it is given |
| `DboardConfig` | Aggregated package configuration; extends `Blackcube\Handler\HandlerConfig` (views alias, layout and debug of the panel handlers) |
| `Modules` | What the declared modules and the active add-ons bring to the panel: RBAC classes, sidebar entries, OAuth2 scopes |

`ScopeProvider` and `ViewInjection` are resolved by autowiring (no explicit definition).

### Alias

`@dboard` points to the package `src/` directory.

## Migrations

The application registers the migration namespace in its own params:

```php
'yiisoft/db-migration' => [
    'sourceNamespaces' => [
        'Blackcube\Dboard\Migrations',
    ],
],
```

The translation tables `yii_source_message` and `yii_message` are created by `blackcube/dcore`, whose migrations run
first; dboard seeds its categories in them (`dboard-common`, `dboard-content`, `dboard-modules`,
`dboard-onboarding`). The labels, hints and option titles of the built-in schemas are the `dcore-schemas` category of
dcore.

9 tables are created:

| Table | Purpose |
|---|---|
| `administrators` | Admin users |
| `passkeyDevices` | Authenticator models of `blackcube/webauthn` |
| `passkeys` | Passkeys of the administrators (`blackcube/webauthn`) |
| `yii_rbac_item` | RBAC roles and permissions |
| `yii_rbac_item_child` | RBAC hierarchy |
| `yii_rbac_assignment` | RBAC user assignments |
| `refreshTokens` | OAuth2 refresh tokens |
| `oauthClients` | OAuth2 public clients registered on an add-on population |
| `authorizationCodes` | OAuth2 authorization codes of an add-on population, with their PKCE challenge |

```bash
./yii migrate/up
```

A base migrated under the former migration names gets its history rewritten first (see [addons.md](addons.md#upgrading-an-existing-base)):

```bash
./yii upgrade
./yii migrate/up
```

## Console commands

| Command | Purpose |
|---|---|
| `dboard:refreshDevices [path]` | Refresh the authenticator models and the icons of the passkeys drawer |
| `dboard:addonList` | List the declared add-ons with their version and status |
| `dboard:addonActivate <id>` | Activate an add-on: migrations, RBAC items |
| `dboard:addonUpdate <id>` | Play the pending migrations of an active add-on |
| `dboard:addonDeactivate <id>` | Deactivate an add-on: its tables, RBAC items and OAuth2 clients are removed |

See [addons.md](addons.md) for add-ons and modules.

## Authentication

Two methods:

- **JWT (OAuth2)** — password grant via `blackcube/oauth2`, access token in cookie (`HttpOnly=false`), refresh token in cookie (`HttpOnly=true`)
- **Passkeys (WebAuthn)** — the ceremonies of `blackcube/webauthn`, run in the browser by `@blackcube/aurelia-webauthn` (see [webauthn.md](webauthn.md))

## RBAC

To enable direct permission assignment (not just roles):

```php
use Yiisoft\Rbac\Manager;

return [
    ManagerInterface::class => static fn (
        ItemsStorageInterface $itemsStorage,
        AssignmentsStorageInterface $assignmentsStorage,
    ) => new Manager(
        itemsStorage: $itemsStorage,
        assignmentsStorage: $assignmentsStorage,
        enableDirectPermissions: true,
    ),
];
```

See [rbac.md](rbac.md) for the full permission/role reference.
