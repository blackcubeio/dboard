<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Commands;

use Blackcube\Webauthn\Commands\RefreshDevicesCommand as WebauthnRefreshDevicesCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Yiisoft\Aliases\Aliases;

/**
 * The passkey devices of blackcube/webauthn, their icons written where the passkeys drawer serves them from
 * (PasskeysAsset) unless another directory is given.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
#[AsCommand(
    name: 'dboard:refreshDevices',
    description: 'Refreshes the passkey devices and the icons of the passkeys drawer from the AAGUID registry',
)]
class RefreshDevicesCommand extends WebauthnRefreshDevicesCommand
{
    public const ICON_DIRECTORY = '@dboard/Assets/Passkeys/Img';

    public function __construct(
        private readonly Aliases $aliases,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'path',
            InputArgument::OPTIONAL,
            'The directory where the icons are written',
            $this->aliases->get(self::ICON_DIRECTORY)
        );
    }
}
