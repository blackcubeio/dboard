<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Migrations;

/**
 * Adds to the translation tables the label of the preview date and the prompts of
 * the content and tag filters: the same completion as AddMissingTranslations, run once
 * more for the keys that came after it.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class M100000000010AddPreviewTranslations extends M100000000007AddMissingTranslations
{
}
