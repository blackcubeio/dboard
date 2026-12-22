# WebAuthn — Passkey Authentication

The passkeys of the administrators are the ones of [`blackcube/webauthn`](https://github.com/blackcubeio/webauthn): its
ceremonies, its single-use challenges kept in the cache of the application (in the session when it has none), its passkey model and its catalogue of
authenticator models. In the browser, [`@blackcube/aurelia-webauthn`](https://www.npmjs.com/package/@blackcube/aurelia-webauthn)
runs the ceremonies. dboard gives the passkey model of an administrator, the routes and the OAuth2 grant of the login.

## Configuration

The relying party is configured in the `blackcube/webauthn` params of the application:

```php
'blackcube/webauthn' => [
    'rpId' => null,            // relying party ID (null = the host of the request)
    'origin' => null,          // origin checked (null = the origin of the request)
    'timeout' => null,         // ceremony timeout in ms (60000)
    'challengeLength' => null, // challenge length in bytes (32)
    'challengeTtl' => null,    // lifetime of a challenge, in seconds (120)
],
```

The challenges are kept in the `Psr\SimpleCache\CacheInterface` of the application. When it has none (the default
`ArrayCache` of `yiisoft/cache`, which forgets everything at the end of the request), they are kept in the session,
which the `SessionMiddleware` of the application opens around the panel.

## Routes

| Route | Handler | Ceremony |
|---|---|---|
| `POST <prefix>/account/{id}/passkeys/challenge` | `Account\PasskeysChallenge` | `enrolOptions()`: the registration options of the signed-in administrator |
| `POST <prefix>/account/{id}/passkeys` | `Account\Passkeys` | `enrol()`: the body `{challenge, name, credential}` |
| `DELETE <prefix>/account/{id}/passkeys` | `Account\Passkeys` | `remove()`: the `passkeyId` of the body |
| `GET <prefix>/account/{id}/passkeys` | `Account\PasskeysInit` | the passkeys drawer, the list of the active passkeys |
| `POST <prefix>/auth/passkeys/challenge` | `Authentication\PasskeyChallenge` | `loginOptions()` |
| `POST <prefix>/auth/passkeys/token` | `Authentication\PasskeyToken` | `verify()`, through the `passkey` grant |

The account routes answer 404 when `{id}` is not the signed-in administrator. A refused enrolment or removal answers
the error toast of the panel; the reason goes to the log of the ceremonies.

## Registration flow

1. The `dboard-passkey-enrol` attribute of the passkeys drawer asks `POST /account/{id}/passkeys/challenge`.
2. The server draws a challenge and keeps it with the administrator and the user handle, the identifier of the
   administrator in base64url; the passkeys the administrator already holds are excluded.
3. The browser calls `navigator.credentials.create()`, then posts `{challenge, name, credential}` to
   `POST /account/{id}/passkeys`.
4. `PasskeyCeremonies::enrol()` takes the challenge, verifies the registration and stores the passkey. A key posted
   without a name is named `Key <date>`.
5. The answer carries the toast and the reload of the list.

## Authentication flow

1. The `dboard-passkey-login` attribute of the sign-in screen asks `POST /auth/passkeys/challenge`.
2. The browser calls `navigator.credentials.get()`, then posts `{challenge, credential}` to `POST /auth/passkeys/token`.
3. `PasskeyToken` hands the body to the OAuth2 server as a `passkey` grant of the `dboard` client. `PasskeyGrant`
   verifies it with `PasskeyCeremonies::verify()` (the challenge taken once, the passkey known and active, the
   signature, the counter saved), then requires the owner to be an active administrator.
4. The tokens are issued as by `POST /auth/token`: the two cookies, and `{redirect}` to the dashboard.

Every refusal answers `401 invalid_grant` with the same message.

## Server classes

| Class | Role |
|---|---|
| `Services\PasskeyCeremonies` | extends `AbstractPasskeyCeremonies` of `blackcube/webauthn`, on `Models\Passkey` |
| `Services\PasskeyGrant` | the `passkey` OAuth2 grant type (`GrantTypeInterface`) |
| `Models\Passkey` | extends `AbstractPasskey`: the owner is the `administratorId` column; relations `getAdministratorQuery()`, `getPasskeyDeviceQuery()` |
| `Handlers\Authentication\PasskeyToken` | extends `Token`: sets `grant_type` and `client_id` of the body |
| `Commands\RefreshDevicesCommand` | `dboard:refreshDevices`, the devices and their icons |

## Browser attributes

| Attribute | Extends | On success | On failure |
|---|---|---|---|
| `dboard-passkey-enrol` | `AbstractWebauthnAttribute` | publishes the `toast` and the `ajaxify` of the answer | the error toast given by `error-title` / `error-content` |
| `dboard-passkey-login` | `AbstractWebauthnAttribute` | goes to the `redirect` of the answer | nothing |

`dboard-passkey-login` removes its `[data-passkey-login="block"]` block, separator included, when the browser cannot do
WebAuthn: the password form stays. Both dispatch the `webauthn-done` and `webauthn-failed` events of
`@blackcube/aurelia-webauthn`.

## Tables

`passkeys`: the columns of `blackcube/webauthn` (`id`, `name`, `type`, `attestationType`, `aaguid`,
`credentialPublicKey`, `userHandle`, `counter`, `transports`, `active`, `dateCreate`, `dateUpdate`) with
`administratorId` as owner (foreign key to `administrators`, cascade); `aaguid` has no foreign key: a passkey keeps the
model its authenticator announced, known by the catalogue or not. `passkeyDevices`: `aaguid`, `name`, `iconLight`,
`iconDark` (the file names of the icons), `dateCreate`, `dateUpdate`.

`M100000000010UpgradePasskeys` brings a base created by an earlier dboard to these columns: the transports of each
passkey are read from its former JSON record, the foreign key from `aaguid` to the devices goes, the icon flags become
file names, then the devices are refreshed. The passkeys already enrolled keep working.

## Authenticator models

```bash
./yii dboard:refreshDevices [path]
```

Refreshes the `passkeyDevices` table from the AAGUID registry of `blackcube/webauthn` and writes the icons where
`PasskeysAsset` publishes them from (`@dboard/Assets/Passkeys/Img`), unless another directory is given.
