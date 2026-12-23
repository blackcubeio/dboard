# dboard — Integration

## Split

- Package: routes, handlers, views, layouts, forms, middlewares, RBAC constants, OAuth2 population server, migrations, translations, compiled assets.
- Application: the Yii3 web application (`yiisoft/config`, router, session, cookies, CSRF, view renderer, error handler), the database connection and `yiisoft/db-migration` with the dboard namespace, the RBAC manager wiring (`CachedRbacManager`, direct permissions), the yiisoft `AssetManager` with `@assets` / `@assetsUrl`, `blackcube/dcore` and `blackcube/fileprovider` configured, the i18n translator with `Dboard::getI18nSources()`, the `oauth2` key paths, and the layout (`main.php`) when the dboard one is not wanted.

## config-plugin (`config/configuration.php:12-23`)

| Group | File | Content |
|---|---|---|
| `params` | `config/common/params.php` | `blackcube/dboard`: `debug` true, `routePrefix` `/dboard`, `rbacClasses` `[Rbac::class]`, `modules` `[]`, `oauth2` (`issuer` `dboard`, `algorithm` `RS256`, `rsPublicKey`, `rsPrivateKey`, `hsKey`, `temporaryPath`), `adminTemplatesAlias` null; `blackcube/dcore`: `upgrades` `[Upgrades\RenameMigrations::class, Upgrades\RenumberMigrations::class]` (`:15-44`) |
| `params-web` | `config/web/params.php` | empty (`:11`) |
| `di` | `config/common/di/dboard.php` | `DboardConfig` (debug, templates alias, prefix, RBAC classes), `Modules` (RBAC classes, declared modules); `ScopeProvider` and `Populations` are autowired on `Modules` (`:19-36`) |
| `di` | `config/common/di/oauth2.php` | `CypherKey` from the `oauth2` params (the `WebauthnConfig` of the passkeys comes from the config plugin of `blackcube/webauthn` and its params) |
| `bootstrap` | `config/common/bootstrap.php` | `@dboard` → the package `src/` (`:15-19`) |
| `routes` | `config/routes.php` | one `Group` on `routePrefix` with `CsrfTokenMiddleware`, `JsonBodyParserMiddleware`, `LocaleMiddleware` (`:219-222`), one sub-group per entity, the groups of the modules and of the add-ons (`:198-212`, an add-on group behind `AddonRoutingMiddleware`), the population OAuth group and the well-known route |
| `params-console` | `config/console/params.php`, `config/console/commands.php` | `dboard:refreshDevices` → `Commands\RefreshDevicesCommand`; `dboard:addonList`, `dboard:addonActivate`, `dboard:addonUpdate`, `dboard:addonDeactivate` → `Commands\Addon*Command` (`config/console/commands.php:17-23`) |

`DboardConfig` (`src/DboardConfig.php:26-44`) extends `Blackcube\Handler\HandlerConfig`: `handlerNamespacePrefix` `Blackcube\Dboard\Handlers\`, `layoutAlias` `<viewsAlias>/Layouts/main.php`; its own type keeps the panel handlers apart from the `HandlerConfig` of the application. It also carries `viewsAlias` (`@dboard/Views`), `cypherKey`, `scopeProvider`, not set by the package DI.

## Left to the application

```php
// RBAC: direct permissions + per-request cache (starter config/common/di/rbac.php)
Manager::class => ['class' => Manager::class, '__construct()' => ['enableDirectPermissions' => true]],
ManagerInterface::class => static fn (Manager $manager): ManagerInterface => new CachedRbacManager($manager),

// Translations from the database
MessageFormatterInterface::class => IntlMessageFormatter::class,
...Dboard::getI18nSources(),

// Migrations
'yiisoft/db-migration' => ['sourceNamespaces' => ['Blackcube\Dboard\Migrations']],
```

`ViewInjection` is listed by the application in the `injections` of its `yiisoft/yii-view-renderer` params (`Reference::to(\Blackcube\Dboard\Services\ViewInjection::class)`); `LocaleMiddleware` must precede `JwtAuthMiddleware` (both are placed by the routes file). `SessionMiddleware` of the application must wrap the dboard group (forms, previews and list modes use the session). The WebAuthn challenges use the `Psr\SimpleCache\CacheInterface` of the application, or the session when it is the default `ArrayCache`.

## Migrations (`src/Migrations/`)

`administrators`, `passkeyDevices` + `passkeys`, `yii_rbac_item` + `yii_rbac_item_child` + `yii_rbac_assignment`, `refreshTokens`, `oauthClients`, `authorizationCodes`. The translation tables `yii_source_message` + `yii_message` are created by `blackcube/dcore` (`M000000000026CreateTranslations`, its migrations run first); dboard seeds its categories in them from `src/i18n/en/<category>.php` (sources) and the other locales, only the keys the base lacks (`M100000000007AddMissingTranslations.php:49-104`; `008` and `010` run it again for the keys added later). The onboarding wizard (`<prefix>/onboarding/step1..3`, `finish`) creates the first administrator and initializes RBAC. The classes are named `M1` + 11 digits (type digit 1): a base migrated under former names runs `./yii upgrade` before `./yii migrate:up`: `Upgrades\RenameMigrations` rewrites the `M0…` names, `Upgrades\RenumberMigrations` the `M1` names of 1.1 (the creation of the translation tables went to dcore, the next migrations moved down by one); both declared under `blackcube/dcore.upgrades` (`config/common/params.php:16-23`). The migrations of an add-on are not listed in `sourceNamespaces`: its activation plays them (`addons.md`).

## Assets

`AppAsset` publishes `@dboard/Assets/App/dist-webpack` through `blackcube/assets` `WebpackAssetBundle` (`src/Assets/AppAsset.php:22-26`); the sources are `src/Assets/App/src` (Aurelia 2 + Tailwind, built with `npm run dist-clean`, `package.json`), both `dist-webpack` and `dist-vite` are committed. `FaviconAsset`, `StaticAsset`, `PasskeysAsset` are plain bundles.

## Translations

Four categories (`dboard-common`, `dboard-content`, `dboard-modules`, `dboard-onboarding`) served by `yiisoft/translator-message-db` through `Dboard::getI18nSources()` (`src/Dboard.php:26-49`); the PHP files under `src/i18n/<locale>/` (de, en, es, fr, it, pt) are the seed, not the runtime source. Form labels go through `Models\Forms\BridgeFormModel::$translateCategory`; the labels, hints and option titles of the schema fields through `$translateElasticCategory` and `Widgets\Elastic::extractItems()`, with the `dcore-schemas` category of dcore.

## Tests

One Codeception suite, `Integration` (`tests/Integration.suite.yml`): nine Cests (`AddonsCest`, `AuthenticationCest`, `DashboardCest`, `ExportImportRoundTripCest`, `FormsIntegrationCest`, `LanguageFormCest`, `ModulesCest`, `SidebarCest`, `TranslationsCest`), on a real MySQL database through `tests/Support/DatabaseCestTrait.php` and `MysqlHelper.php`; `vendor/bin/codecept run`.
