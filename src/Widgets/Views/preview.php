<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

/**
 * @var bool $active
 * @var Blackcube\Dboard\Models\Forms\PreviewForm $formModel
 * @var string $toggleUrl
 * @var Yiisoft\Translator\TranslatorInterface|null $translator
 */

use Blackcube\Bleet\Bleet;
use Yiisoft\Html\Html;

?>
<?php echo Html::openTag('div', [
    'dboard-preview' => '',
    'data-preview-active' => $active === true ? '1' : '0',
    'data-preview-url' => $toggleUrl,
    'class' => 'flex items-center',
]); ?>

    <?php
    // No display utility here: the attribute swaps the two buttons with the
    // hidden class, which must stay the only word on their display.
    $toggleClasses = [
        'size-9',
        'shrink-0',
        'cursor-pointer',
        'rounded-md',
        'p-2.5',
        'transition-colors',
        'hover:bg-white/5',
        'hover:text-white',
        'focus-visible:outline-2',
        'focus-visible:outline-accent-400',
    ];
    $previewLabel = $translator?->translate('Preview', category: 'dboard-common') ?? 'Preview';
    ?>
    <?php echo Bleet::button()
            ->icon('eye')
            ->outline()
            ->attribute('data-preview', 'toggle')
            ->attribute('aria-label', $previewLabel)
            ->buttonClass(...$toggleClasses, ...[
                'text-accent-300',
                $active === true ? null : 'hidden',
            ]); ?>
    <?php echo Bleet::button()
            ->icon('eye-slash')
            ->outline()
            ->attribute('data-preview', 'toggle')
            ->attribute('aria-label', $previewLabel)
            ->buttonClass(...$toggleClasses, ...[
                'text-secondary-400',
                $active === true ? 'hidden' : null,
            ]); ?>

    <?php echo Html::openTag('div', [
        'data-preview' => 'panel',
        'class' => 'hidden absolute inset-x-0 bottom-full mb-2 z-10 origin-bottom bg-white rounded-lg shadow-xl ring-1 ring-secondary-900/5 p-3 opacity-0 scale-95 transition-all duration-300 dark:bg-primary-900 dark:ring-white/10',
    ]); ?>
        <?php echo Html::openTag('div', [
            'class' => 'flex items-end gap-2',
        ]); ?>
            <?php echo Html::openTag('div', [
                'class' => 'flex-1',
            ]); ?>
                <?php echo Bleet::input($formModel, 'simulateDate')
                        ->date()
                        ->fieldData([
                            'preview' => 'date',
                        ])
                        ->primary()
                        ->render(); ?>
            <?php echo Html::closeTag('div'); ?>
            <?php echo Bleet::button()
                    ->icon('x-mark')
                    ->outline()
                    ->primary()
                    ->attribute('data-preview', 'clear')
                    ->render(); ?>
        <?php echo Html::closeTag('div'); ?>
        <?php echo Html::openTag('div', [
            'class' => 'mt-2',
        ]); ?>
            <?php
                $activateLabel = $translator?->translate('Activate', category: 'dboard-common') ?? 'Activate';
                $deactivateLabel = $translator?->translate('Deactivate', category: 'dboard-common') ?? 'Deactivate';
            ?>
            <?php echo Bleet::button($active === true ? $deactivateLabel : $activateLabel)
                    ->primary()
                    ->sm()
                    ->addClass('w-full')
                    ->attribute('data-preview', 'apply')
                    ->attribute('data-preview-activate', $activateLabel)
                    ->attribute('data-preview-deactivate', $deactivateLabel); ?>
        <?php echo Html::closeTag('div'); ?>
    <?php echo Html::closeTag('div'); ?>

<?php echo Html::closeTag('div'); ?>
