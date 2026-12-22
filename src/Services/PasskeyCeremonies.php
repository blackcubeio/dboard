<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Services;

use Blackcube\Dboard\Models\Passkey;
use Blackcube\Webauthn\AbstractPasskeyCeremonies;

/**
 * The passkey ceremonies of the administrators: the account handlers enrol, list and remove with them, the passkey
 * grant verifies the logins with them.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class PasskeyCeremonies extends AbstractPasskeyCeremonies
{
    protected function getPasskeyClass(): string
    {
        return Passkey::class;
    }
}
