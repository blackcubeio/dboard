<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\Bleet\Bleet;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * @var Yiisoft\View\WebView $this
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var UrlGeneratorInterface $urlGenerator
 * @var TranslatorInterface $translator
 */

?>
<div class="dboard-surface p-8">
    <div class="mb-8">
        <?php echo Bleet::step()
            ->current(2)
            ->addStep($translator->translate('Information', category: 'dboard-onboarding'), $urlGenerator->generate('dboard.onboarding.step1'))
            ->addStep($translator->translate('Verification', category: 'dboard-onboarding'), $urlGenerator->generate('dboard.onboarding.step2'))
            ->addStep($translator->translate('Confirmation', category: 'dboard-onboarding'), $urlGenerator->generate('dboard.onboarding.step3'))
            ->addStep($translator->translate('Finished', category: 'dboard-onboarding'), $urlGenerator->generate('dboard.onboarding.finish'))
            ->render();
        ?>
    </div>

    <div class="text-center mb-8">
        <div class="flex justify-center mb-4">
            <div class="rounded-xl bg-primary-950 p-2 text-white dark:bg-white/10">
                <?php echo Bleet::icon()
                    ->logo('blackcube')
                    ->addClass('size-16');
                ?>
            </div>
        </div>
        <div class="flex justify-center mb-4">
            <div class="bg-success-100 rounded-full p-3">
                <?php echo Bleet::svg()
                    ->solid('check-circle')
                    ->addClass('size-12', 'text-success-600');
                ?>
            </div>
        </div>
        <h2 class="text-2xl font-semibold tracking-tight text-secondary-950 dark:text-white"><?php echo $translator->translate('Confirmation', category: 'dboard-onboarding'); ?></h2>
        <p class="mt-2 text-secondary-500 dark:text-secondary-400"><?php echo $translator->translate('Your administrator account has been created successfully.', category: 'dboard-onboarding'); ?></p>
    </div>

    <div class="flex justify-center">
        <?php echo Bleet::a($translator->translate('Finish', category: 'dboard-onboarding'), $urlGenerator->generate('dboard.onboarding.finish'))
            ->button()
            ->accent()
            ->render();
        ?>
    </div>
</div>
