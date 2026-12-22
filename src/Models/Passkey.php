<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Models;

use Blackcube\Webauthn\Models\AbstractPasskey;
use Blackcube\Webauthn\Models\PasskeyDevice;
use Yiisoft\ActiveRecord\ActiveQueryInterface;
use Yiisoft\ActiveRecord\ActiveRecordInterface;
use Yiisoft\ActiveRecord\Trait\MagicRelationsTrait;

/**
 * The passkey of an administrator: the passkey of blackcube/webauthn, owned through the administratorId column.
 *
 * @property Administrator|null $administrator
 * @property PasskeyDevice|null $passkeyDevice
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Passkey extends AbstractPasskey
{
    use MagicRelationsTrait;

    protected int $administratorId;

    public static function queryByOwnerId(int|string $ownerId): ActiveQueryInterface
    {
        return static::query()
            ->andWhere([
                'administratorId' => (int) $ownerId,
            ]);
    }

    public static function query(ActiveRecordInterface|string|null $modelClass = null): ScopedQuery
    {
        return new ScopedQuery($modelClass ?? static::class);
    }

    /**
     * The owner as the panel identifies it: Administrator::getId() is a string (UserInterface of blackcube/oauth2), the
     * ceremonies compare the two strictly.
     */
    public function getOwnerId(): int|string
    {
        return (string) $this->administratorId;
    }

    public function setOwnerId(int|string $ownerId): void
    {
        $this->administratorId = (int) $ownerId;
    }

    public function getAdministratorId(): ?int
    {
        return $this->administratorId ?? null;
    }

    public function getAdministratorQuery(): ActiveQueryInterface
    {
        return $this->hasOne(Administrator::class, [
            'id' => 'administratorId',
        ]);
    }

    public function getPasskeyDeviceQuery(): ActiveQueryInterface
    {
        return $this->hasOne(PasskeyDevice::class, [
            'aaguid' => 'aaguid',
        ]);
    }
}
