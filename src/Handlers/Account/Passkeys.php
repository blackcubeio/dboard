<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Account;

use Blackcube\Bleet\Enums\DialogResponseAction;
use Blackcube\Bleet\Enums\UiLevel;
use Blackcube\Bleet\Helper\AureliaCommunication;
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
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The passkeys of the signed-in administrator (POST = enrol, DELETE = remove), through the ceremonies of
 * blackcube/webauthn. POST receives the body of @blackcube/aurelia-webauthn, {challenge, name, credential}; DELETE
 * the credential identifier of the passkey to remove.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Passkeys extends AbstractAjaxHandler
{
    private bool $saved = false;
    private bool $deleted = false;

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

    private function handleCreate(): void
    {
        $body = $this->getBodyParams();
        if (is_array($body) === true && empty($body['name']) === true) {
            $body['name'] = 'Key ' . date('d/m/Y H:i');
        }

        $administrator = $this->models['main'];
        $passkey = $this->passkeyCeremonies->enrol($administrator->getId(), $body, $this->request);
        if ($passkey === null) {
            throw new \RuntimeException('Passkey refused.');
        }

        $this->saved = true;
    }

    private function handleDelete(): void
    {
        $body = $this->getBodyParams();
        $passkeyId = $body['passkeyId'] ?? null;

        if (is_string($passkeyId) === false) {
            throw new \RuntimeException('Missing passkey ID.');
        }

        $administrator = $this->models['main'];
        if ($this->passkeyCeremonies->remove($administrator->getId(), $passkeyId) === false) {
            throw new \RuntimeException('Passkey not found.');
        }

        $this->deleted = true;
    }

    /**
     * {@inheritdoc}
     */
    protected function process(): Output
    {
        $method = $this->request->getMethod();

        if ($method === Method::POST) {
            $this->handleCreate();
        } elseif ($method === Method::DELETE) {
            $this->handleDelete();
        }

        if ($this->saved === true || $this->deleted === true) {
            $refreshUrl = $this->urlGenerator->generate(
                'dboard.account.passkeys.init',
                $this->extractPrimaryKeysFromModel()
            );
            $message = $this->saved
                ? $this->translator->translate('Passkey added.', category: 'dboard-modules')
                : $this->translator->translate('Passkey deleted.', category: 'dboard-modules');

            $output = new Output(OutputType::Json, [
                ...AureliaCommunication::dialog(DialogResponseAction::Keep),
                ...AureliaCommunication::toast($this->translator->translate('Success', category: 'dboard-modules'), $message, UiLevel::Success),
                ...AureliaCommunication::ajaxify('passkeys-list', $refreshUrl),
            ]);
        } else {
            $output = new Output(OutputType::Json, []);
        }

        return $output;
    }
}