<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Types;

use Blackcube\Dcore\Enums\ElasticSchemaKind;
use Blackcube\Dcore\Models\ElasticSchema;
use Blackcube\Dcore\Models\Type;
use Blackcube\Dcore\Models\TypeElasticSchema;
use Blackcube\Dboard\Handlers\Commons\AbstractEdit;
use Blackcube\Dboard\Models\Forms\TypeElasticSchemaForm;
use Blackcube\Dboard\Models\Forms\TypeForm;
use Blackcube\BridgeFormModel\BridgeFormModel;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;

/**
 * Type edit action.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Edit extends AbstractEdit
{
    /** @var TypeElasticSchemaForm[] */
    protected array $typeElasticSchemas = [];

    protected function getModelClass(): string { return Type::class; }
    protected function getFormModelClass(): string { return TypeForm::class; }
    protected function getEntityName(): string { return 'type'; }
    protected function getViewPrefix(): string { return 'Types'; }
    protected function getListRoute(): string { return 'dboard.types'; }

    protected function setup(): ?Output
    {
        $setupOutput = parent::setup();
        if ($setupOutput === null) {
            $typeId = $this->models['main']->getId();

            $elasticSchemasQuery = ElasticSchema::query()
                ->andWhere([
                    'hidden' => false,
                    'kind' => [
                        ElasticSchemaKind::Common->value,
                        ElasticSchemaKind::Bloc->value,
                    ],
                ])
                ->orderBy([
                    'name' => SORT_ASC,
                ]);
            $typeElasticSchemaPivotsQuery = TypeElasticSchema::query()
                ->andWhere([
                    'typeId' => $typeId,
                ]);
            $typeElasticSchemaPivots = [];
            /** @var TypeElasticSchema $typeElasticSchemaPivot */
            foreach ($typeElasticSchemaPivotsQuery->each() as $typeElasticSchemaPivot) {
                $typeElasticSchemaPivots[$typeElasticSchemaPivot->getElasticSchemaId()] = $typeElasticSchemaPivot;
            }
            $this->typeElasticSchemas = [];

            /** @var ElasticSchema $elasticSchema */
            foreach ($elasticSchemasQuery->each() as $elasticSchema) {
                $typeElasticSchema = $typeElasticSchemaPivots[$elasticSchema->getId()] ?? null;

                $form = new TypeElasticSchemaForm(translator: $this->translator);
                if ($typeElasticSchema !== null) {
                    $form->initFromModel($typeElasticSchema);
                    $form->setAllowed(true);
                }
                $form->setTypeId($typeId);
                $form->setElasticSchemaId($elasticSchema->getId());
                $form->setElasticSchemaName($elasticSchema->getName());
                $form->setScenario('edit');
                $this->typeElasticSchemas[$elasticSchema->getId()] = $form;
            }

            if ($this->request->getMethod() === Method::POST) {
                BridgeFormModel::loadMultiple($this->typeElasticSchemas, $this->getBodyParams());
            }
        }

        return $setupOutput;
    }

    protected function afterSave(bool $inTransaction): void
    {
        if ($inTransaction === true) {
            $typeId = $this->models['main']->getId();
            $typeElasticSchemaPivotsQuery = TypeElasticSchema::query()
                ->andWhere([
                    'typeId' => $typeId,
                ]);
            $typeElasticSchemaPivots = [];
            /** @var TypeElasticSchema $typeElasticSchemaPivot */
            foreach ($typeElasticSchemaPivotsQuery->each() as $typeElasticSchemaPivot) {
                $typeElasticSchemaPivots[$typeElasticSchemaPivot->getElasticSchemaId()] = $typeElasticSchemaPivot;
            }
            foreach ($this->typeElasticSchemas as $form) {
                $elasticSchemaId = (int) $form->getElasticSchemaId();
                $allowed = $form->isAllowed();

                $typeElasticSchema = $typeElasticSchemaPivots[$elasticSchemaId] ?? null;

                if ($allowed === true && $typeElasticSchema === null) {
                    $typeElasticSchema = new TypeElasticSchema();
                    $typeElasticSchema->setTypeId($typeId);
                    $typeElasticSchema->setElasticSchemaId($elasticSchemaId);
                    $typeElasticSchema->save();
                } elseif ($allowed === false && $typeElasticSchema !== null) {
                    $typeElasticSchema->delete();
                }
            }
        }
    }

    protected function prepareOutputData(Output $output): Output
    {
        $output = parent::prepareOutputData($output);

        if ($output->getType() !== OutputType::Redirect) {
            $output = $output->withMergedParams([
                'allowedElasticSchemas' => $this->typeElasticSchemas,
            ]);
        }

        return $output;
    }
}