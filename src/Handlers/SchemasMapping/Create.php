<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\SchemasMapping;

use Blackcube\Dcore\Enums\ElasticSchemaKind;
use Blackcube\Dcore\Models\ElasticSchema;
use Blackcube\Dcore\Models\SchemaSchema;
use Blackcube\Dboard\Handlers\Commons\AbstractCreate;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Blackcube\Dboard\Models\Forms\SchemaSchemaForm;
use Yiisoft\Router\CurrentRoute;

/**
 * SchemaSchema create action.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Create extends AbstractCreate
{
    protected function getModelClass(): string { return SchemaSchema::class; }
    protected function getFormModelClass(): string { return SchemaSchemaForm::class; }
    protected function getEntityName(): string { return 'schemaSchema'; }
    protected function getViewPrefix(): string { return 'SchemasMapping'; }
    protected function getListRoute(): string { return 'dboard.xeo.mapping'; }
    protected function getSuccessRoute(): string { return 'dboard.xeo.mapping.edit'; }

    protected function primaryKeys(): array
    {
        return [
            'regularElasticSchemaId',
            'xeoElasticSchemaId',
        ];
    }

    /**
     * {@inheritdoc}
     * Override: pivot table has uninitialized int PKs on new instance,
     * so we initialize them to 0 before bridging.
     */
    protected function setup(): ?Output
    {
        $actionModels = $this->getActionModels();

        foreach ($actionModels as $name => $actionModel) {
            if ($actionModel->hasModel() === true) {
                $model = new SchemaSchema();
                $model->setRegularElasticSchemaId(0);
                $model->setXeoElasticSchemaId(0);
                $this->models[$name] = $model;
            }
            if ($actionModel->hasFormModel() === true) {
                $formModel = $actionModel->getFormModel($this->models[$name]);
                if ($formModel !== null) {
                    $this->formModels[$name] = $formModel;
                }
            }
        }

        return null;
    }

    protected function prepareOutputData(Output $output): Output
    {
        $output = parent::prepareOutputData($output);

        if ($output->getType() === OutputType::Render) {
            $output = $output->withMergedParams([
                'regularOptions' => $this->getRegularOptions(),
                'xeoOptions' => $this->getXeoOptions(),
            ]);
        }

        return $output;
    }

    private function getRegularOptions(): array
    {
        $options = [];
        $query = ElasticSchema::query()
            ->andWhere([
                'hidden' => false,
            ])
            ->andWhere([
                'not in',
                'kind',
                [
                    ElasticSchemaKind::Xeo->value,
                ],
            ])
            ->orderBy([
                'name' => SORT_ASC,
            ]);
        /** @var ElasticSchema $schema */
        foreach ($query->each() as $schema) {
            $options[$schema->getId()] = $schema->getName() . ' (' . $schema->getKind()->value . ')';
        }
        return $options;
    }

    private function getXeoOptions(): array
    {
        $options = [];
        $query = ElasticSchema::query()
            ->andWhere([
                'hidden' => false,
                'kind' => ElasticSchemaKind::Xeo->value,
            ])
            ->orderBy([
                'name' => SORT_ASC,
            ]);
        /** @var ElasticSchema $schema */
        foreach ($query->each() as $schema) {
            $options[$schema->getId()] = $schema->getName();
        }
        return $options;
    }
}
