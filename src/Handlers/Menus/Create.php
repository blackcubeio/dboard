<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Menus;

use Blackcube\Dcore\Models\Host;
use Blackcube\Dcore\Models\Language;
use Blackcube\Dcore\Models\Menu;
use Blackcube\Dboard\Handlers\Commons\AbstractCreate;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Blackcube\Dboard\Enums\TreePosition;
use Blackcube\Dboard\Models\Forms\MenuForm;

/**
 * Menu create action.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Create extends AbstractCreate
{
    protected function getModelClass(): string { return Menu::class; }
    protected function getFormModelClass(): string { return MenuForm::class; }
    protected function getEntityName(): string { return 'menu'; }
    protected function getViewPrefix(): string { return 'Menus'; }
    protected function getListRoute(): string { return 'dboard.menus'; }
    protected function getSuccessRoute(): string { return 'dboard.menus.edit'; }
    protected function getMaxLevel(): int { return 4; }

    protected function getDefaultMoveTarget(): ?array
    {
        $defaultMoveTarget = null;
        $last = Menu::query()->orderBy([
            'dateCreate' => SORT_DESC,
        ])->one();
        if ($last !== null) {
            $defaultMoveTarget = [
                'targetId' => $last->getId(),
                'mode' => TreePosition::After->value,
            ];
        }
        return $defaultMoveTarget;
    }

    protected function prepareOutputData(Output $output): Output
    {
        $output = parent::prepareOutputData($output);
        if ($output->getType() === OutputType::Render) {
            $output = $output->withMergedParams([
                'languageQuery' => Language::query()->active()->orderBy([
                    'name' => SORT_ASC,
                ]),
                'hostQuery' => Host::query()->orderBy([
                    'name' => SORT_ASC,
                ]),
            ]);
        }
        return $output;
    }
}
