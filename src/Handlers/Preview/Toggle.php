<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Handlers\Preview;

use Blackcube\Dboard\DboardConfig;
use Blackcube\Dboard\Handlers\Commons\AbstractAjaxHandler;
use Blackcube\Dcore\Services\PreviewManager;
use Blackcube\Handler\Output;
use Blackcube\Handler\OutputType;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Toggle preview mode on/off.
 * Writes preview state to session.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Toggle extends AbstractAjaxHandler
{
    private bool $active = false;
    private ?string $simulateDate = null;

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
        private readonly SessionInterface $session,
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

    /**
     * {@inheritdoc}
     */
    protected function getActionModels(): array
    {
        return [];
    }

    /**
     * Writes the preview state in the session and answers it.
     */
    protected function process(): Output
    {
        $body = $this->request->getParsedBody();
        $this->active = (bool) ($body['active'] ?? false);
        $this->simulateDate = $body['simulateDate'] ?? null;

        if ($this->simulateDate !== null && trim($this->simulateDate) === '') {
            $this->simulateDate = null;
        }

        if ($this->active === false) {
            $this->session->remove(PreviewManager::SESSION_KEY);
        } else {
            $this->session->set(PreviewManager::SESSION_KEY, [
                'active' => true,
                'simulateDate' => $this->simulateDate,
            ]);
        }

        return new Output(OutputType::Json, [
            'success' => true,
            'active' => $this->active,
            'simulateDate' => $this->simulateDate,
        ]);
    }
}
