<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Account;

use Blackcube\Dboard\Components\ActionModel;
use Blackcube\Dboard\DboardConfig;
use Blackcube\Dboard\Handlers\Commons\AbstractAjaxHandler;
use Blackcube\Dboard\Models\Administrator;
use Blackcube\Dboard\Services\PasskeyCeremonies;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The registration options of a passkey for the signed-in administrator: the challenge is kept with the
 * administrator and the user handle, the identifier of the administrator in base64url.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class PasskeysChallenge extends AbstractAjaxHandler
{
    public function __construct(
        LoggerInterface $logger,
        DboardConfig $dboardConfig,
        WebViewRenderer $viewRenderer,
        ResponseFactoryInterface $responseFactory,
        JsonResponseFactory $jsonResponseFactory,
        UrlGeneratorInterface $urlGenerator,
        Aliases $aliases,
        TranslatorInterface $translator,
        CurrentRoute $currentRoute,
        protected PasskeyCeremonies $passkeyCeremonies,
    ) {
        parent::__construct(
            logger: $logger,
            dboardConfig: $dboardConfig,
            viewRenderer: $viewRenderer,
            responseFactory: $responseFactory,
            jsonResponseFactory: $jsonResponseFactory,
            urlGenerator: $urlGenerator,
            aliases: $aliases,
            translator: $translator,
            currentRoute: $currentRoute,
        );
    }

    protected function getActionModels(): array
    {
        return [
            'main' => new ActionModel(
                modelClass: Administrator::class,
                formModelClass: null,
                isMain: true,
            ),
        ];
    }

    protected function setup(): ?Output
    {
        $setupOutput = parent::setup();
        if ($setupOutput === null) {
            $currentUserId = $this->request->getAttribute('userId');
            $administrator = $this->models['main'];
            if ($currentUserId === null || $currentUserId !== $administrator->getId()) {
                $setupOutput = new Output(OutputType::Status, [
                    'status' => Status::NOT_FOUND,
                ]);
            }
        }

        return $setupOutput;
    }

    /**
     * {@inheritdoc}
     */
    protected function process(): Output
    {
        $administrator = $this->models['main'];
        $userHandle = rtrim(strtr(base64_encode((string) $administrator->getId()), '+/', '-_'), '=');

        return new Output(OutputType::Json, $this->passkeyCeremonies->enrolOptions(
            $administrator->getId(),
            $userHandle,
            $administrator->getEmail(),
            $administrator->getName(),
            $this->request
        ));
    }
}
