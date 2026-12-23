<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\Dcore\Data\ActiveQueryPaginator;
use Blackcube\Dcore\Models\Content;
use Blackcube\Dboard\Enums\ListMode;
use Blackcube\Dboard\Helpers\RouteHelper;
use Blackcube\Dboard\Models\Administrator;
use Blackcube\Dboard\Models\Forms\FilterNodeForm;
use Blackcube\Dboard\Models\Forms\PageForm;
use Blackcube\Dboard\Models\Forms\SearchForm;
use Blackcube\Bleet\Bleet;
use Blackcube\Dboard\Widgets\Widgets;
use Yiisoft\Html\Html;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * @var Yiisoft\View\WebView $this
 * @var UrlGeneratorInterface $urlGenerator
 * @var TranslatorInterface $translator
 * @var Administrator $administrator
 * @var ActiveQueryPaginator $paginator
 * @var SearchForm $searchForm
 * @var PageForm $pageForm
 * @var FilterNodeForm $filterNodeForm
 * @var CurrentRoute $currentRoute
 * @var ListMode $mode
 * @var int|null $nodeId
 * @var string|null $csrf
 */

$isFlat = $mode === ListMode::Flat;
$nodeOptions = RouteHelper::create()->getContentOptions(query: Content::query());

?>


        <main class="flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <?php echo Widgets::pageHeading($translator->translate('Contents', category: 'dboard-content'))
                ->addAction(Bleet::a($translator->translate('Create', category: 'dboard-common'), $urlGenerator->generate('dboard.contents.create'))
                    ->button()
                    ->icon('plus')
                    ->accent()
                    ->render())
                ->render();
            ?>

            <?php echo Html::form()->post($urlGenerator->generate('dboard.contents'))->csrf($csrf)->attribute('class', 'mb-4')->open(); ?>
                <?php echo Bleet::input($searchForm, 'search')
                    ->placeholder($translator->translate('Search', category: 'dboard-common'))
                    ->iconLeft('magnifying-glass')
                    ->hideLabel()
                    ->text()
                    ->render();
                ?>
            <?php echo Html::form()->close(); ?>

            <?php echo Html::form()->post($urlGenerator->generate('dboard.contents'))->csrf($csrf)->attribute('class', 'mb-4 flex flex-wrap items-center justify-end gap-4')->open(); ?>
                <?php echo Bleet::select($filterNodeForm, 'nodeId')
                    ->hideLabel()
                    ->prompt($translator->translate('-- All contents --', category: 'dboard-content'))
                    ->optionsData($nodeOptions)
                    ->addContainerClass('w-92')
                    ->searchable()
                    ->searchPlaceholder($translator->translate('Search...', category: 'dboard-common'))
                    ->emptyText($translator->translate('No results', category: 'dboard-common'))
                    ->secondary()
                    ->render();
                ?>
                <?php echo Bleet::toggle($filterNodeForm, 'modeFlat')
                    ->label($translator->translate('Recent', category: 'dboard-common'))
                    ->secondary()
                    ->render();
                ?>
                <?php echo Bleet::submitButton('OK')
                    ->ghost()
                    ->secondary()
                    ->render();
                ?>
            <?php echo Html::form()->close(); ?>

            <div class="dboard-surface p-4">
                <blak-ajaxify id="contents-list">
                <?php
                    $listView = $isFlat === true ? 'Contents/_list_flat' : 'Contents/_list';
                    echo $this->render($listView, [
                        'urlGenerator' => $urlGenerator,
                        'administrator' => $administrator,
                        'paginator' => $paginator,
                        'searchForm' => $searchForm,
                        'pageForm' => $pageForm,
                        'currentRoute' => $currentRoute,
                        'levelOffset' => $levelOffset,
                        'items' => $items ?? null,
                    ]);
                ?>
                </blak-ajaxify>
            </div>

            <div class="mt-6">
                <?php echo Widgets::pagination($paginator, $urlGenerator, $translator)
                    ->showInfo()
                    ->primary()
                    ->render();
                ?>
            </div>
        </main>
