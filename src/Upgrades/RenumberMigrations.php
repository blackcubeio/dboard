<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Upgrades;

use Blackcube\Dboard\Migrations\M100000000005CreateOauthClients;
use Blackcube\Dboard\Migrations\M100000000006CreateAuthorizationCodes;
use Blackcube\Dboard\Migrations\M100000000007AddMissingTranslations;
use Blackcube\Dboard\Migrations\M100000000008AddAddonTranslations;
use Blackcube\Dboard\Migrations\M100000000009UpgradePasskeys;
use Blackcube\Dcore\Migrations\M000000000026CreateTranslations;
use Blackcube\Dcore\Upgrades\MigrationRenameUpgrade;

/**
 * The creation of the translation tables went to dcore (M000000000026CreateTranslations)
 * and the dboard migrations after it moved down by one: a base migrated under the
 * 1.1 names (M100000000005CreateTranslations … M100000000009AddAddonTranslations) gets
 * its history rewritten, without running any migration.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class RenumberMigrations extends MigrationRenameUpgrade
{
    protected function getRenames(): array
    {
        return [
            'Blackcube\\Dboard\\Migrations\\M100000000005CreateTranslations' => M000000000026CreateTranslations::class,
            'Blackcube\\Dboard\\Migrations\\M100000000006CreateOauthClients' => M100000000005CreateOauthClients::class,
            'Blackcube\\Dboard\\Migrations\\M100000000007CreateAuthorizationCodes' => M100000000006CreateAuthorizationCodes::class,
            'Blackcube\\Dboard\\Migrations\\M100000000008AddMissingTranslations' => M100000000007AddMissingTranslations::class,
            'Blackcube\\Dboard\\Migrations\\M100000000009AddAddonTranslations' => M100000000008AddAddonTranslations::class,
            'Blackcube\\Dboard\\Migrations\\M100000000010UpgradePasskeys' => M100000000009UpgradePasskeys::class,
        ];
    }
}
