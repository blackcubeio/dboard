<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Commons;

use Blackcube\Dboard\DboardConfig;
use Blackcube\Dboard\Components\ActionModel;
use Blackcube\Dboard\Traits\DboardViewsTrait;
use Blackcube\BridgeFormModel\BridgeFormModel;
use Blackcube\Handler\AbstractPipelineHandler;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\ActiveRecord\ActiveRecord;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Pipeline handler of the admin panel (blackcube/handler AbstractPipelineHandler) that loads its models and form
 * models from getActionModels(): setup() loads them and answers a 404 when the main model of the route is missing,
 * setupMethod() loads the form models from the body of a non-GET request; the subclass implements process().
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
abstract class AbstractModelHandler extends AbstractPipelineHandler implements ViewsAliasInterface
{
    use DboardViewsTrait;

    /**
     * @var array<string, ActiveRecord> Loaded model instances indexed by name
     */
    protected array $models = [];

    /**
     * @var array<string, BridgeFormModel> Loaded form model instances indexed by name
     */
    protected array $formModels = [];

    public function __construct(
        LoggerInterface $logger,
        protected DboardConfig $dboardConfig,
        WebViewRenderer $viewRenderer,
        ResponseFactoryInterface $responseFactory,
        JsonResponseFactory $jsonResponseFactory,
        UrlGeneratorInterface $urlGenerator,
        Aliases $aliases,
        protected TranslatorInterface $translator,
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
     * Returns the action model configurations.
     * Each configuration defines how to load a model and its associated form model.
     *
     * @return array<string, ActionModel> Action model configurations indexed by name
     */
    abstract protected function getActionModels(): array;

    /**
     * Returns the primary key field names.
     * Override for composite or non-standard PKs.
     *
     * @return array<string> Field names (e.g., ['id'] or ['domain', 'name'])
     */
    protected function primaryKeys(): array
    {
        return [
            'id',
        ];
    }

    /**
     * Extracts primary keys from the route.
     *
     * @return array<string, array<string, mixed>|null> Primary keys indexed by action model name
     */
    protected function extractPrimaryKeysFromRoute(): array
    {
        $keys = [];
        foreach ($this->primaryKeys() as $field) {
            $keys[$field] = $this->currentRoute->getArgument($field);
        }
        return [
            'main' => $keys,
        ];
    }

    /**
     * Extracts primary keys from a loaded model.
     *
     * @param string $name The model name
     * @return array<string, mixed> Route parameters
     */
    protected function extractPrimaryKeysFromModel(string $name = 'main'): array
    {
        return $this->models[$name]->primaryKeyValues();
    }

    /**
     * Loads all models and form models.
     * Answers a 404 when a main model with a primary key in the route is not found in the database.
     */
    protected function setup(): ?Output
    {
        $setupOutput = null;
        $actionModels = $this->getActionModels();
        $primaryKeys = $this->extractPrimaryKeysFromRoute();

        foreach ($actionModels as $name => $actionModel) {
            if ($setupOutput === null) {
                $pkey = $primaryKeys[$name] ?? null;

                if ($actionModel->hasModel() === true) {
                    $model = $actionModel->getModel($pkey);
                    if ($model !== null) {
                        $this->models[$name] = $model;

                        if ($actionModel->isMain() === true && $pkey !== null && $model->isNew() === true) {
                            $setupOutput = new Output(OutputType::Status, [
                                'status' => Status::NOT_FOUND,
                            ]);
                        }
                    }
                }

                if ($setupOutput === null && $actionModel->hasFormModel() === true) {
                    $model = $this->models[$name] ?? null;
                    $formModel = $actionModel->getFormModel($model);
                    if ($formModel !== null) {
                        $this->formModels[$name] = $formModel;
                    }
                }
            }
        }

        return $setupOutput;
    }

    /**
     * For non-GET requests, loads the form models from the request body.
     */
    protected function setupMethod(): ?Output
    {
        $bodyParams = $this->getBodyParams();
        if ($bodyParams !== null) {
            foreach ($this->formModels as $formModel) {
                $formModel->load($bodyParams);
            }
        }
        return null;
    }
}
