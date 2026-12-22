<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Administrators;

use Blackcube\Dboard\Handlers\Commons\AbstractEdit;
use Blackcube\Dboard\Models\Administrator;
use Blackcube\Dboard\Models\Forms\AdministratorForm;
use Blackcube\Dboard\Helpers\LocaleHelper;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;

/**
 * Administrator edit action.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Edit extends AbstractEdit
{
    protected function getModelClass(): string { return Administrator::class; }
    protected function getFormModelClass(): string { return AdministratorForm::class; }
    protected function getEntityName(): string { return 'administrator'; }
    protected function getViewPrefix(): string { return 'Administrators'; }
    protected function getListRoute(): string { return 'dboard.administrators'; }

    protected function prepareOutputData(Output $output): Output
    {
        $output = parent::prepareOutputData($output);
        if ($output->getType() !== OutputType::Redirect) {
            $output = $output->withMergedParams([
                'localeOptions' => LocaleHelper::getOptions(),
            ]);
        }
        return $output;
    }
}
