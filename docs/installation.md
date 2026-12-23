# Installation

```bash
composer require blackcube/dboard
```

## Requirements

- PHP ^8.2
- Blackcube packages, `^2.0`: `blackcube/active-record`, `blackcube/assets`, `blackcube/bleet`, `blackcube/bridge-form`,
  `blackcube/bridge-form-model`, `blackcube/dcore`, `blackcube/fileprovider`, `blackcube/handler`, `blackcube/html`,
  `blackcube/injector`, `blackcube/oauth2`, `blackcube/resumable`, `blackcube/webauthn`
- Yii3: `yiisoft/active-record` ^1.1, `yiisoft/aliases` ^3.1, `yiisoft/cookies` ^1.2, `yiisoft/data-response` ^2.2,
  `yiisoft/db` ^2.1, `yiisoft/db-migration` ^2.2, `yiisoft/db-mysql` ^2.0, `yiisoft/event-dispatcher` ^1.1,
  `yiisoft/html` ^4.3, `yiisoft/http` ^1.4, `yiisoft/rbac` ^2.1, `yiisoft/router` ^4.0,
  `yiisoft/router-fastroute` ^4.0, `yiisoft/session` ^3.0, `yiisoft/strings` ^2.8, `yiisoft/translator` ^3.2,
  `yiisoft/translator-message-db` ^1.1, `yiisoft/validator` ^2.6, `yiisoft/yii-console` ^2.4,
  `yiisoft/yii-view-renderer` ^7.4
- PSR: `psr/clock` ^1.0, `psr/http-message` ^2.0, `psr/http-server-handler` ^1.0, `psr/http-server-middleware` ^1.0,
  `psr/log` ^3.0
- `vlucas/phpdotenv` ^5.8

Composer installs them with the package.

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
./yii migrate:up
```

A base migrated under the former migration names gets its history rewritten first (see [addons.md](addons.md#upgrading-an-existing-base)):

```bash
./yii upgrade
./yii migrate:up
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

To enable direct permission assignment (not just roles), the application defines the yiisoft `Manager` with `enableDirectPermissions` and wraps it in `CachedRbacManager` (see [performance.md](performance.md)), as the Blackcube starter does:

```php
// config/common/di/rbac.php
use Blackcube\Dboard\Services\CachedRbacManager;
use Yiisoft\Rbac\AssignmentsStorageInterface;
use Yiisoft\Rbac\Db\AssignmentsStorage;
use Yiisoft\Rbac\Db\ItemsStorage;
use Yiisoft\Rbac\ItemsStorageInterface;
use Yiisoft\Rbac\Manager;
use Yiisoft\Rbac\ManagerInterface;

return [
    ItemsStorageInterface::class => ItemsStorage::class,
    AssignmentsStorageInterface::class => AssignmentsStorage::class,
    Manager::class => [
        'class' => Manager::class,
        '__construct()' => [
            'enableDirectPermissions' => true,
        ],
    ],
    ManagerInterface::class => static fn (Manager $manager): ManagerInterface => new CachedRbacManager($manager),
];
```

See [rbac.md](rbac.md) for the full permission/role reference.
