<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Commons;

use Blackcube\Dboard\DboardConfig;
use Blackcube\Dboard\Traits\DboardViewsTrait;
use Blackcube\Dcore\Data\ActiveQueryPaginator;
use Blackcube\Handler\AbstractPipelineHandler;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Blackcube\Dboard\Models\Forms\PageForm;
use Blackcube\Dboard\Models\Forms\SearchForm;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\ActiveRecord\ActiveQuery;
use Yiisoft\ActiveRecord\ActiveRecordInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Abstract index action for listing models with pagination and search.
 * Uses SearchForm and PageForm with lazy loading for handling request parameters.
 * Pipeline (blackcube/handler): setup() builds the query and its paginator, process() renders the page (the list
 * alone for an AJAX request), prepareOutputData() lets a subclass complete the view parameters.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
abstract class AbstractIndex extends AbstractPipelineHandler implements ViewsAliasInterface
{
    use DboardViewsTrait;

    /**
     * @var SearchForm|null The search form instance
     */
    protected ?SearchForm $searchForm = null;

    /**
     * @var PageForm|null The page form instance
     */
    protected ?PageForm $pageForm = null;

    /**
     * @var ActiveQuery|null The query for fetching models
     */
    protected ?ActiveQuery $query = null;

    /**
     * @var ActiveQueryPaginator|null The paginator instance
     */
    protected ?ActiveQueryPaginator $paginator = null;

    public function __construct(
        LoggerInterface $logger,
        protected DboardConfig $dboardConfig,
        WebViewRenderer $viewRenderer,
        ResponseFactoryInterface $responseFactory,
        JsonResponseFactory $jsonResponseFactory,
        UrlGeneratorInterface $urlGenerator,
        Aliases $aliases,
        protected TranslatorInterface $translator,
        protected SessionInterface $session,
        CurrentRoute $currentRoute,
    ) {
        parent::__construct(
            logger: $logger,
            config: $dboardConfig,
            viewRenderer: $viewRenderer,
            responseFactory: $responseFactory,
            jsonResponseFactory: $jsonResponseFactory,
            urlGenerator: $urlGenerator,
            aliases: $aliases,
            currentRoute: $currentRoute,
        );
    }

    /**
     * Returns the model class name.
     *
     * @return string Fully qualified class name of the ActiveRecord model
     */
    abstract protected function getModelClass(): string;

    /**
     * Returns the view prefix for templates.
     *
     * @return string The view prefix (e.g., 'Contents', 'Tags')
     */
    abstract protected function getViewPrefix(): string;

    /**
     * Returns the order by clause for the query.
     *
     * @return array<string, int> Column to sort direction mapping
     */
    protected function getOrderBy(): array
    {
        return [
            'left' => SORT_ASC,
        ];
    }

    /**
     * Returns the level offset for tree display.
     * Override in subclasses for node filtering support.
     */
    protected function getLevelOffset(): int
    {
        return 0;
    }

    /**
     * Returns the view name for full page rendering.
     * If prefixed with /, root-relative (/ stripped). Otherwise, prefixed with getViewPrefix().
     *
     * @return string The view name
     */
    protected function getView(): string
    {
        return 'index';
    }

    /**
     * Returns the view name for list partial rendering (AJAX).
     * If prefixed with /, root-relative (/ stripped). Otherwise, prefixed with getViewPrefix().
     *
     * @return string The view name
     */
    protected function getListView(): string
    {
        return '_list';
    }

    /**
     * Returns the column name used for search.
     * Override this method to change the search column.
     *
     * @return string The column name to search in
     */
    protected function getSearchColumn(): string
    {
        return 'name';
    }

    /**
     * Returns the page form instance with lazy loading.
     * Loads query parameters only (pagination links).
     *
     * @return PageForm The page form instance
     */
    protected function getPageForm(): PageForm
    {
        if ($this->pageForm === null) {
            $this->pageForm = new PageForm(translator: $this->translator);
            $this->pageForm->load($this->request->getQueryParams(), '');
        }
        return $this->pageForm;
    }

    /**
     * Returns the search form instance with lazy loading.
     * Loads query parameters first, then body parameters if POST.
     *
     * @return SearchForm The search form instance
     */
    protected function getSearchForm(): SearchForm
    {
        if ($this->searchForm === null) {
            $this->searchForm = new SearchForm(translator: $this->translator);
            $this->searchForm->setScenario('simple');
            $this->searchForm->load($this->request->getQueryParams(), '');

            $bodyParams = $this->getBodyParams();
            if ($bodyParams !== null) {
                $this->searchForm->load($bodyParams);
            }
        }
        return $this->searchForm;
    }

    /**
     * Builds the query with search and pagination.
     */
    protected function setup(): ?Output
    {
        $modelClass = $this->getModelClass();
        $this->query = $modelClass::query()
            ->orderBy($this->getOrderBy());

        if ($this->getSearchForm()->getSearch() !== '') {
            $this->query = $this->query->andWhere([
                'like',
                $this->getSearchColumn(),
                $this->getSearchForm()->getSearch(),
            ]);
        }

        $this->paginator = (new ActiveQueryPaginator($this->query))
            ->withPageSize($this->getPageSize())
            ->withCurrentPage((int) $this->getPageForm()->getPage());

        return null;
    }

    /**
     * Reads the current page items, eager-loading their relations to avoid N+1.
     * Returns null when the handler does not eager-load: the view then reads the
     * paginator itself (unchanged behaviour).
     *
     * @return array<int, mixed>|null The populated page items, or null
     */
    protected function eagerLoad(): ?array
    {
        return null;
    }

    /**
     * Loads records of the given class whose id is in $ids, indexed by id.
     * Single query via an IN clause — building block for eagerLoad() overrides.
     *
     * @param class-string $class The ActiveRecord class to load
     * @param array<int, int> $ids The ids to load
     * @return array<int, mixed> Records indexed by their id
     */
    protected function getIndexedRecords(string $class, array $ids): array
    {
        $records = [];
        if (empty($ids) === false) {
            $recordsQuery = $class::query()->andWhere([
                'in',
                'id',
                array_values($ids),
            ]);
            /** @var ActiveRecordInterface $record */
            foreach ($recordsQuery->each() as $record) {
                $records[$record->getId()] = $record;
            }
        }

        return $records;
    }

    /**
     * Renders the page, or the list alone for an AJAX request.
     */
    protected function process(): Output
    {
        $view = $this->isAjax() === true ? $this->getListView() : $this->getView();
        $viewPath = str_starts_with($view, '/') === true ? substr($view, 1) : $this->getViewPrefix() . '/' . $view;
        $outputType = $this->isAjax() === true ? OutputType::Partial : OutputType::Render;

        $viewParams = [
            'paginator' => $this->paginator,
            'searchForm' => $this->getSearchForm(),
            'pageForm' => $this->getPageForm(),
            'urlGenerator' => $this->urlGenerator,
            'currentRoute' => $this->currentRoute,
            'levelOffset' => $this->getLevelOffset(),
        ];

        $items = $this->eagerLoad();
        if ($items !== null) {
            $viewParams['items'] = $items;
        }

        return new Output($outputType, $viewParams, $viewPath);
    }
}
