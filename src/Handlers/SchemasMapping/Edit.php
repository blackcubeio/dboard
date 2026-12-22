<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\SchemasMapping;

use Blackcube\Dcore\Enums\ElasticSchemaKind;
use Blackcube\Dcore\Models\ElasticSchema;
use Blackcube\Dcore\Models\SchemaSchema;
use Blackcube\Dboard\Handlers\Commons\AbstractEdit;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Blackcube\Dboard\Models\Forms\SchemaSchemaForm;
use Yiisoft\Router\CurrentRoute;

/**
 * SchemaSchema edit action.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Edit extends AbstractEdit
{
    protected function getModelClass(): string { return SchemaSchema::class; }
    protected function getFormModelClass(): string { return SchemaSchemaForm::class; }
    protected function getEntityName(): string { return 'schemaSchema'; }
    protected function getViewPrefix(): string { return 'SchemasMapping'; }
    protected function getListRoute(): string { return 'dboard.xeo.mapping'; }
    protected function stayOnPageAfterSave(): bool { return true; }

    protected function primaryKeys(): array
    {
        return [
            'regularElasticSchemaId',
            'xeoElasticSchemaId',
        ];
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
