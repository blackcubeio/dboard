<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\Dboard\Models\Administrator;
use Blackcube\Html\Aurelia;
use Blackcube\Bleet\Bleet;
use Yiisoft\ActiveRecord\ActiveQueryInterface;
use Yiisoft\Html\Html;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * @var Yiisoft\View\WebView $this
 * @var TranslatorInterface $translator
 * @var Administrator $administrator
 * @var ActiveQueryInterface $passkeysQuery
 * @var UrlGeneratorInterface $urlGenerator
 * @var CurrentRoute $currentRoute
 */

$challengeUrl = $urlGenerator->generate('dboard.account.passkeys.challenge', [
    'id' => $administrator->getId(),
]);
$enrolUrl = $urlGenerator->generate('dboard.account.passkeys', [
    'id' => $administrator->getId(),
]);
?>
<div class="p-6">
    <div class="mb-4">
        <?php echo Bleet::h3($administrator->getName())->render(); ?>
        <?php echo Bleet::p($translator->translate('Manage your WebAuthn passkeys.', category: 'dboard-modules'))->secondary()->render(); ?>
    </div>

    <blak-ajaxify id="passkeys-list">
        <?php echo $this->render('Account/_passkeys-list-content', [
            'administrator' => $administrator,
            'passkeysQuery' => $passkeysQuery,
            'urlGenerator' => $urlGenerator,
        ]); ?>
    </blak-ajaxify>

    <div class="mt-4">
        <?php
        $passkeyEnrolAttributes = Aurelia::attributesCustomAttribute([
            'challengeUrl' => $challengeUrl,
            'enrolUrl' => $enrolUrl,
            'errorTitle' => $translator->translate('Error', category: 'dboard-common'),
            'errorContent' => $translator->translate('Failed to add passkey.', category: 'dboard-common'),
        ]);
        ?>
        <?php echo Bleet::button($translator->translate('Add a passkey', category: 'dboard-modules'))
            ->icon('plus')
            ->primary()
            ->attribute('dboard-passkey-enrol', $passkeyEnrolAttributes)
            ->render();
        ?>
    </div>

    <div class="flex gap-4 pt-6 mt-6 border-t border-secondary-200">
        <?php echo Bleet::button($translator->translate('Close', category: 'dboard-common'))
            ->secondary()
            ->attribute('data-dialog', 'close')
            ->render();
        ?>
    </div>
</div>
