# dboard — Authentication

## Flow

1. `GET|POST <prefix>/login` (`Authentication\Login`, `LoginForm`): the password is checked through `Administrator::queryByIdentifierAndPassword()` and the browser receives the two cookies (see below). `POST <prefix>/auth/token` (`Authentication\Token`) is the OAuth2 token endpoint of the `dboard` population: grants `password`, `refresh_token` and `passkey` (`config/routes.php:301-303`); the passkey login has its own token route, below.
2. Every guarded route carries `JwtAuthMiddleware` (`config/routes.php`): `withRbac([...])` for a permission list, bare class for "authenticated", `optional()` for a route open to anonymous visitors where the administrator is attached when present (`src/Middlewares/JwtAuthMiddleware.php:82-109`).
3. `LocaleMiddleware` runs first and sets the translator locale from `Accept-Language` when the primary language is one of `LocaleHelper::getLocales()` (`src/Middlewares/LocaleMiddleware.php:36-64`); `JwtAuthMiddleware` then applies the administrator locale when set (`JwtAuthMiddleware.php:171-174`).

## `JwtAuthMiddleware` (`src/Middlewares/JwtAuthMiddleware.php`)

Extends `blackcube/oauth2` `AbstractJwtMiddleware`. Constructor: `CypherKey`, `ScopeProvider`, `ClockInterface`, `ResponseFactoryInterface`, `UrlGeneratorInterface`, `DboardConfig`, `LoggerInterface`, `ManagerInterface` (RBAC), `TranslatorInterface`, `WebViewRenderer`, `Aliases` (`:63-77`).

`process()` (`:128-221`):

- Tokens: cookies `access_token` and `refresh_token`, an `Authorization: Bearer` header replacing the access cookie (`:223-236`).
- The access token is parsed, its `iss` must equal `CypherKey::getId()` (the `oauth2.issuer` param), then validated with the key (`:241-260`). Invalid or missing with a refresh cookie → `refreshAccessToken()`: a `refresh_token` grant played on an in-process bshaffer server built from `PopulationConfig` `dboard` (`Administrator`, `Client`, `RefreshToken`, `CypherKey`, access TTL 1 h, refresh TTL 15 days, grants `password` + `refresh_token`) and `Oauth2Storage` (`:265-346`); the token bodies are masked in the logs (`HIDE_TOKENS`, `:387-406`).
- No claims: anonymous → the handler when `optional`, else a `302` to `dboard.login` with `redirect=<request target>` for a GET (`:153-158`, `:348-371`).
- Claims: `Administrator::query()->andWhere(['id' => sub])->active()->one()`, else the login redirect (`:160-169`). Required permissions: one of them must pass `userHasPermission()`, else the `Forbidden/index` view with the guest layout and `403` (`:176-187`, `:373-382`).
- Granted: `ViewInjection::setUserId()` / `setAdministrator()`, request attributes `userId` and `administrator`, then the handler (`:189-195`); fresh tokens are written back as cookies on the route prefix path, `SameSite=Lax`, `Secure`, access `HttpOnly=false` (read by the Aurelia side), refresh `HttpOnly=true` (`:197-215`).

## Passkeys (WebAuthn)

The ceremonies, challenges, passkey model and authenticator catalogue are the ones of `blackcube/webauthn`; dboard gives the owner, the routes and the grant. Challenges are single-use, kept in the PSR-16 cache of the application, in the session when the container gives the default `ArrayCache` (no cache); the relying party is configured in the `blackcube/webauthn` params.

- `Services\PasskeyCeremonies` extends `Blackcube\Webauthn\AbstractPasskeyCeremonies`, `getPasskeyClass()` = `Models\Passkey` (`src/Services/PasskeyCeremonies.php:24-30`). `Models\Passkey` extends `AbstractPasskey`: owner column `administratorId` (`queryByOwnerId()`, `getOwnerId()` as a string like `Administrator::getId()`, the ceremonies compare strictly, `setOwnerId()`), `query()` returns a `ScopedQuery`, relations `getAdministratorQuery()` and `getPasskeyDeviceQuery()` to `Blackcube\Webauthn\Models\PasskeyDevice` (`src/Models/Passkey.php:29-80`).
- Registration: `GET <prefix>/account/{id}/passkeys` (`Account\PasskeysInit`) returns the passkeys drawer; `POST <prefix>/account/{id}/passkeys/challenge` (`Account\PasskeysChallenge`) answers `enrolOptions(administratorId, base64url(administratorId), email, name, request)` (`src/Handlers/Account/PasskeysChallenge.php:95-107`); `POST` on the account route (`Account\Passkeys`) calls `enrol()` with the body `{challenge, name, credential}` (no name: `Key <date>`), `DELETE` calls `remove()` with `passkeyId`; a refusal throws, answered as the error toast of the ajax handler (`src/Handlers/Account/Passkeys.php:100-144`). The three account routes answer 404 when `{id}` is not the signed-in administrator (`config/routes.php:279-291`).
- Authentication: `POST <prefix>/auth/passkeys/challenge` (`Authentication\PasskeyChallenge`) answers `loginOptions()`; `POST <prefix>/auth/passkeys/token` (`Authentication\PasskeyToken` extends `Token`, `prepareTokenParameters()` adds `grant_type=passkey` and `client_id=dboard`, `src/Handlers/Authentication/PasskeyToken.php:22-31`) runs the OAuth2 server; `Services\PasskeyGrant::validateRequest()` calls `verify(['challenge', 'credential'], request)` then requires an active administrator owning the passkey; any refusal is `401 invalid_grant` `Passkey refused` (`src/Services/PasskeyGrant.php:44-73`). The tokens and cookies are those of `Token` (`config/routes.php:293-304`).
- Browser: `dboard-passkey-enrol` and `dboard-passkey-login` extend `AbstractWebauthnAttribute` of `@blackcube/aurelia-webauthn` (`src/Assets/App/src/app/attributes/passkey-enrol.ts`, `passkey-login.ts`): the enrolment publishes the `toast` / `ajaxify` of the answer (an error toast on failure), the login follows `redirect`; the login attribute removes `[data-passkey-login="block"]` when WebAuthn is unavailable.
- Devices: `dboard:refreshDevices [path]` (`Commands\RefreshDevicesCommand` extends the command of `blackcube/webauthn`, default path `@dboard/Assets/Passkeys/Img`, `src/Commands/RefreshDevicesCommand.php:30-49`) fills `passkeyDevices` and writes the icons `PasskeysAsset` publishes; `iconLight` / `iconDark` are file names.
- `M100000000010UpgradePasskeys`: adds `transports` (read from the former `jsonData`), drops `jsonData`, drops the foreign key `fk_passkeys_aaguid` (a passkey of a model missing from the catalogue is accepted), turns the icon flags into strings, then runs `dboard:refreshDevices`; passkeys already enrolled keep working (id, public key and user handle were already base64url).

## Keys

`CypherKey` of `blackcube/oauth2` is bound from the `oauth2` params: `issuer` (the key id and JWT `iss`), `algorithm` (`RS256` default), `rsPublicKey` / `rsPrivateKey` paths (generated on first use when missing), `hsKey` for `HS*`, `temporaryPath` (`config/common/di/oauth2.php:16-26`).

## `ViewInjection` (`src/Services/ViewInjection.php`)

`CommonParametersInjectionInterface` of yii-view-renderer: every view receives `administrator`, `userCan` (closure on the RBAC manager), `ssrRoutes` (the `SsrRouteProviderInterface` routes as `route => label`, when `blackcube/ssr` is present) and `translator` (`:91-99`). State is static, filled by the middleware (`:49-57`).

## Administrator (`src/Models/Administrator.php`)

`UserInterface` of `blackcube/oauth2`: `getId()`, `getIdentifier()` (email), password hashed in `setPassword()`, `getLocale()`, `isActive()`, `getRestrictedScopes()`, `getPasskeysQuery()`; `query()` returns a `ScopedQuery` with `active()` (`src/Models/ScopedQuery.php:53-60`); `queryById()`, `queryByIdentifier()`, `queryByIdentifierAndPassword()` (`src/Models/Administrator.php:166-185`). Account screen: `Account\Index` (`AccountForm`, own profile and locale).
