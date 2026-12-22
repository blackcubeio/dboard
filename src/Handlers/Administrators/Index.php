<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Administrators;

use Blackcube\Dcore\Data\ActiveQueryPaginator;
use Blackcube\Dboard\Handlers\Commons\AbstractIndex;
use Blackcube\Dboard\Models\Administrator;
use Yiisoft\Router\CurrentRoute;
use Blackcube\Handler\Output;

/**
 * Administrators index action.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Index extends AbstractIndex
{
    protected function getModelClass(): string
    {
        return Administrator::class;
    }

    protected function getViewPrefix(): string
    {
        return 'Administrators';
    }

    protected function getOrderBy(): array
    {
        return [
            'lastname' => SORT_ASC,
            'firstname' => SORT_ASC,
        ];
    }

    protected function setup(): ?Output
    {
        $modelClass = $this->getModelClass();
        $this->query = $modelClass::query()
            ->orderBy($this->getOrderBy());

        $search = $this->getSearchForm()->getSearch();
        if ($search !== '') {
            $this->query = $this->query->andWhere([
                'or',
                [
                    'like',
                    'firstname',
                    $search,
                ],
                [
                    'like',
                    'lastname',
                    $search,
                ],
                [
                    'like',
                    'email',
                    $search,
                ],
            ]);
        }

        $this->paginator = (new ActiveQueryPaginator($this->query))
            ->withPageSize($this->getPageSize())
            ->withCurrentPage((int) $this->getPageForm()->getPage());

        return null;
    }

    protected function prepareOutputData(Output $output): Output
    {
        $output = parent::prepareOutputData($output);
        $output = $output->withMergedParams([
            'currentUserId' => $this->request->getAttribute('userId'),
        ]);
        return $output;
    }
}
