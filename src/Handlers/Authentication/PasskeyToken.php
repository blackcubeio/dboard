<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Authentication;

/**
 * The token route of the passkey login: the body of @blackcube/aurelia-webauthn, {challenge, credential}, is a
 * request of the passkey grant of the dboard client. The tokens are issued as by Token: the cookies, then the
 * redirection to the dashboard.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class PasskeyToken extends Token
{
    protected function prepareTokenParameters(array $tokenParameters): array
    {
        return array_merge($tokenParameters, [
            'grant_type' => 'passkey',
            'client_id' => 'dboard',
        ]);
    }
}
