<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Contents;

use Blackcube\Dcore\Models\Bloc;
use Blackcube\Dcore\Models\Content;
use Blackcube\Dcore\Models\ContentBloc;
use Blackcube\Dboard\Handlers\Commons\AbstractAjaxHandler;
use Blackcube\Dboard\Components\ActionModel;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Blackcube\Bleet\Bleet;
use Blackcube\Bleet\Enums\DialogResponseAction;
use Blackcube\Bleet\Enums\DialogType;
use Blackcube\Bleet\Helper\AureliaCommunication;
use Yiisoft\ActiveRecord\ActiveRecord;
use Yiisoft\Router\CurrentRoute;

/**
 * Content bloc delete init action (GET).
 * Displays delete confirmation modal for a bloc.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class BlocDeleteInit extends AbstractAjaxHandler
{
    protected ?ActiveRecord $pivot = null;
    protected ?Bloc $bloc = null;

    protected function getActionModels(): array
    {
        return [
            'main' => new ActionModel(
                modelClass: Content::class,
                formModelClass: null,
                isMain: true,
            ),
        ];
    }

    protected function setup(): ?Output
    {
        $setupOutput = parent::setup();
        if ($setupOutput === null) {
            $blocId = $this->currentRoute->getArgument('blocId');
            $this->bloc = Bloc::query()
                ->andWhere([
                    'id' => $blocId,
                ])
                ->one();

            if ($this->bloc === null) {
                throw new \RuntimeException('Block not found.');
            }

            $model = $this->models['main'];
            $this->pivot = ContentBloc::query()
                ->andWhere([
                    'contentId' => $model->getId(),
                    'blocId' => $this->bloc->getId()
                ])
                ->one();

            if ($this->pivot === null) {
                throw new \RuntimeException('This block does not belong to this content.');
            }
        }

        return $setupOutput;
    }

    /**
     * {@inheritdoc}
     */
    protected function process(): Output
    {
        $model = $this->models['main'];

        $elasticSchema = $this->bloc->elasticSchema;
        $blocName = $elasticSchema?->name ?? 'Bloc #' . $this->bloc->getId();
        $message = $this->translator->translate('Block "{name}" will be permanently deleted.', [
            'name' => $blocName,
        ], 'dboard-content');

        $content = (string) $this->renderPartial('Commons/_delete-content', [
            'message' => $message,
            'formAction' => $this->urlGenerator->generate(
                $this->currentRoute->getName(),
                [
                    'id' => $model->getId(),
                    'blocId' => $this->bloc->getId(),
                ]
            ),
        ])->getBody();

        return new Output(OutputType::Json, [
            ...AureliaCommunication::dialog(DialogResponseAction::Keep),
            ...AureliaCommunication::dialogContent(Bleet::dialogFrame(DialogType::Modal)
                ->title($this->translator->translate('Delete block', category: 'dboard-content'))
                ->danger()
                ->content($content)
                ->render()),
        ]);
    }
}
