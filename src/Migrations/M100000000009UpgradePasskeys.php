<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Migrations;

use Blackcube\Dboard\Commands\RefreshDevicesCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Query\Query;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

/**
 * Brings the passkey tables to the models of blackcube/webauthn: the transports of each passkey are read from the
 * JSON record it was stored with, which goes; the icons of a device become the names of their files. The foreign key
 * from passkeys.aaguid to the devices goes: a passkey keeps the model its authenticator announced, known by the
 * catalogue or not, and a model missing from it no longer refuses the passkey. The devices and their icons are then
 * refreshed from the AAGUID registry of the package.
 *
 * The passkeys keep working: the credential identifier, the public key and the user handle were already stored in
 * base64url.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class M100000000009UpgradePasskeys implements RevertibleMigrationInterface
{
    public function __construct(
        private readonly RefreshDevicesCommand $refreshDevicesCommand,
    ) {
    }

    public function up(MigrationBuilder $b): void
    {
        $b->addColumn('{{%passkeys}}', 'transports', ColumnBuilder::string()->notNull()->defaultValue(''));

        $storedPasskeysQuery = (new Query($b->getDb()))
            ->select([
                'id',
                'jsonData',
            ])
            ->from('{{%passkeys}}');

        /** @var array{id: string, jsonData: ?string} $storedPasskey */
        foreach ($storedPasskeysQuery->each() as $storedPasskey) {
            $transports = [];
            if ($storedPasskey['jsonData'] !== null) {
                $credentialRecord = json_decode($storedPasskey['jsonData'], true);
                if (is_array($credentialRecord) === true && is_array($credentialRecord['transports'] ?? null) === true) {
                    $transports = $credentialRecord['transports'];
                }
            }
            $b->update('{{%passkeys}}', [
                'transports' => implode(',', $transports),
            ], [
                'id' => $storedPasskey['id'],
            ]);
        }

        $b->dropColumn('{{%passkeys}}', 'jsonData');
        $b->dropForeignKey('{{%passkeys}}', 'fk_passkeys_aaguid');
        $b->alterColumn('{{%passkeyDevices}}', 'iconLight', ColumnBuilder::string());
        $b->alterColumn('{{%passkeyDevices}}', 'iconDark', ColumnBuilder::string());

        $this->refreshDevicesCommand->run(new ArrayInput([]), new NullOutput());
    }

    public function down(MigrationBuilder $b): void
    {
        $b->update('{{%passkeyDevices}}', [
            'iconLight' => '0',
        ], [
            'iconLight' => null,
        ]);
        $b->update('{{%passkeyDevices}}', [
            'iconDark' => '0',
        ], [
            'iconDark' => null,
        ]);
        $b->update('{{%passkeyDevices}}', [
            'iconLight' => '1',
        ], [
            'not',
            [
                'iconLight' => '0',
            ],
        ]);
        $b->update('{{%passkeyDevices}}', [
            'iconDark' => '1',
        ], [
            'not',
            [
                'iconDark' => '0',
            ],
        ]);
        $b->alterColumn('{{%passkeyDevices}}', 'iconLight', ColumnBuilder::boolean()->notNull()->defaultValue(false));
        $b->alterColumn('{{%passkeyDevices}}', 'iconDark', ColumnBuilder::boolean()->notNull()->defaultValue(false));
        $knownAaguidsQuery = (new Query($b->getDb()))
            ->select([
                'aaguid',
            ])
            ->from('{{%passkeyDevices}}');
        $b->update('{{%passkeys}}', [
            'aaguid' => null,
        ], [
            'not in',
            'aaguid',
            $knownAaguidsQuery,
        ]);
        $b->addForeignKey(
            '{{%passkeys}}',
            'fk_passkeys_aaguid',
            [
                '[[aaguid]]',
            ],
            '{{%passkeyDevices}}',
            [
                '[[aaguid]]',
            ],
            'SET NULL',
            'CASCADE'
        );
        $b->addColumn('{{%passkeys}}', 'jsonData', ColumnBuilder::text());
        $b->dropColumn('{{%passkeys}}', 'transports');
    }
}
