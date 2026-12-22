<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Commons;

use Blackcube\Bleet\Enums\UiLevel;
use Blackcube\Bleet\Helper\AureliaCommunication;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;

/**
 * Pipeline handler of the admin panel answering AJAX requests: an exception thrown by process() is logged and
 * answered as an error toast (its message in debug mode, a generic one otherwise).
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
abstract class AbstractAjaxHandler extends AbstractModelHandler
{
    /**
     * Logs the exception and answers an error toast. Override it to add actions (close the drawer, the modal).
     */
    protected function prepareErrorOutput(\Throwable $exception): Output
    {
        $this->logger->error($exception->getMessage(), [
            'exception' => $exception,
        ]);
        $message = $this->debug === true ? $exception->getMessage() : 'Internal server error';

        return new Output(OutputType::Json, [
            ...AureliaCommunication::toast(
                $this->translator->translate('Error', category: 'dboard-common'),
                $message,
                UiLevel::Danger
            ),
        ]);
    }
}
