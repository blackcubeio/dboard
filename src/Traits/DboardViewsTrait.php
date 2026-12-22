<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Traits;

/**
 * The views of a dboard handler, for the simple handlers and the pipeline handlers alike: the views root is the
 * alias of the panel settings (an addon handler overrides getViewsAlias() to render its own views in the dboard
 * layout), views are named from that root whatever the handler namespace, and the sizes of the paginated lists.
 * The using class holds the DboardConfig in $dboardConfig and the Aliases in $aliases.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
trait DboardViewsTrait
{
    public function getViewsAlias(): string
    {
        return $this->dboardConfig->viewsAlias;
    }

    protected function getViewPath(): string
    {
        return $this->aliases->get($this->getViewsAlias());
    }

    protected function extractViewPath(string $view): string
    {
        return $view;
    }

    protected function getPageSize(): int
    {
        return 20;
    }

    protected function getListSize(): int
    {
        return 10;
    }
}
