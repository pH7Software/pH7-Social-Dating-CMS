<?php

namespace PH7;

use PH7\Framework\Mvc\Router\Uri;

defined('PH7') or exit('Restricted access');

$sSampleUrl = Uri::get(PH7_ADMIN_MOD, 'setting', 'sample');
$fnEscape = static fn (string $sValue): string => htmlspecialchars($sValue, ENT_QUOTES, 'UTF-8');
$fnSelect = static function (string $sKey) use ($aOptions, $aValues, $fnEscape): void {
    [$sLabel, $aItems] = $aOptions[$sKey];
    ?>
    <label><?= $fnEscape($sLabel) ?>
        <select name="design[<?= $sKey ?>]" class="form-control">
            <?php foreach ($aItems as $sOption => $sCaption): ?>
                <option value="<?= $sOption ?>" <?= $aValues[$sKey] === $sOption ? 'selected' : '' ?>><?= $fnEscape($sCaption) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php
};
$fnText = static function (string $sKey, string $sLabel, string $sPlaceholder, int $iLength) use ($aValues, $fnEscape): void {
    ?>
    <label><?= $fnEscape($sLabel) ?>
        <input class="form-control" name="design[<?= $sKey ?>]" maxlength="<?= $iLength ?>"
               placeholder="<?= $fnEscape($sPlaceholder) ?>" value="<?= $fnEscape($aValues[$sKey]) ?>" />
    </label>
    <?php
};
$fnColor = static function (string $sKey, string $sTitle) use ($aValues, $fnEscape): void {
    ?>
    <div class="studio-color"><span class="studio-colour-name"><?= $fnEscape($sTitle) ?></span>
        <span>
            <input type="color" aria-label="<?= $fnEscape($sTitle) ?>" data-color="<?= $sKey ?>"
                   value="<?= $aValues[$sKey] ?: $aValues['primary'] ?>" />
            <input type="text" name="design[<?= $sKey ?>]" value="<?= $aValues[$sKey] ?>"
                   aria-label="<?= $fnEscape($sTitle . ' ' . t('hex value')) ?>"
                   placeholder="<?= $sKey === 'primary' ? '#bd245a' : t('Auto') ?>" pattern="#[0-9a-fA-F]{6}"
                   maxlength="7" <?= $sKey === 'primary' ? 'required' : '' ?> />
        </span>
    </div>
    <?php
};
$fnImage = static function (string $sKey, string $sTitle) use ($aValues, $fnEscape): void {
    ?>
    <label><?= $fnEscape($sTitle) ?><input type="file" name="<?= $sKey ?>" accept="image/jpeg,image/png" /></label>
    <?php if ($aValues[$sKey]): ?>
        <img src="<?= DesignImageCore::url($sKey, $aValues[$sKey]) ?>" width="64" alt="" />
        <label><input type="checkbox" name="remove_<?= $sKey ?>" /> <?= t('Remove image') ?></label>
    <?php endif ?>
    <?php
};
?>
<form id="studio" data-confirm="<?= $fnEscape(t('Replace the live design and discard the draft?')) ?>" method="post" enctype="multipart/form-data" data-preview="<?= $fnEscape($sSampleUrl) ?>"
      data-preview-token="<?= $fnEscape($sSampleToken) ?>" data-defaults="<?= $fnEscape($sDefaults) ?>">
    <input type="hidden" name="security_token" value="<?= $fnEscape($sToken) ?>" />
    <input type="hidden" name="revision" value="<?= $fnEscape($sRevision) ?>" />
    <a class="sr-only sr-only-focusable" href="#studio-page"><?= t('Jump to the preview') ?></a>
    <header class="studio-toolbar">
        <div>
            <strong><?= $bDraft ? t('Saved draft') : ($bLive ? t('Published design') : t('Original theme')) ?></strong>
            <p id="studio-status" role="status" data-changed="<?= t('Unpublished changes') ?>"
               data-failed="<?= t('Preview unavailable. Check the fields or reload the editor.') ?>"
               data-fix="<?= t('Button colours adjusted for this preview mode.') ?>"
               data-import="<?= t('Check the theme file and use a valid design exported from this editor.') ?>">
                <?= t('Save a draft to keep editing privately. Publish when ready.') ?>
            </p>
        </div>
        <button class="btn btn-default" name="intent" value="draft"><?= t('Save draft') ?></button>
        <button class="btn btn-primary" name="intent" value="publish"><?= t('Publish design') ?></button>
    </header>
    <div class="studio-grid">
        <div class="studio-controls">
            <fieldset>
                <legend><?= t('Start with a look') ?></legend>
                <?php $fnSelect('theme'); ?>
                <p><?= t('Current theme: %0%. Choose a preset to change the layout, or keep your homepage as it is.', $fnEscape($sCurrentTheme)) ?></p>
                <label><?= t('Choose a starting point') ?>
                    <select id="studio-preset" class="form-control">
                        <option value=""><?= t('Keep my choices') ?></option>
                        <option value="dating"><?= t('Dating · Berry') ?></option>
                        <option value="match"><?= t('Matchmaking · Ink') ?></option>
                        <option value="clubs"><?= t('Interest groups · Forest') ?></option>
                        <option value="members"><?= t('Membership · Indigo') ?></option>
                    </select>
                </label>
                <?php $fnColor('primary', t('Brand colour')); $fnColor('secondary', t('Accent (optional)')); $fnSelect('style'); ?>
            </fieldset>
            <details><summary><?= t('Brand identity') ?></summary>
                <p><?= t('Leave blank to inherit your existing name and translated slogan.') ?></p>
                <?php $fnText('name', t('Display name'), $sName, 50); $fnText('tagline', t('Tagline'), $sTagline, 110); ?>
                <?php $fnImage('icon', t('Logo and app icon (square, at least 512 px)')); $fnImage('cover', t('Welcome background')); ?>
                <p><?= t('PNG or JPEG, up to 2 MB and 6 megapixels. Only upload artwork you can publish. Save the draft to optimise your images.') ?></p>
                <a href="<?= $fnEscape($sGeneral) ?>#p=icon"><?= t('Original site name and logo') ?></a>
            </details>
            <details><summary><?= t('Colours and typography') ?></summary>
                <?php $fnSelect('mode'); $fnSelect('font'); ?>
                <?php if ($bButtonOverride): ?>
                    <p><?= t('Your site-wide button colours are active. Choose theme colours in General Settings to use this palette.') ?></p>
                    <?php foreach (['button', 'label', 'hover'] as $sKey): ?>
                        <input type="hidden" name="design[<?= $sKey ?>]" value="<?= $fnEscape($aValues[$sKey]) ?>" />
                    <?php endforeach ?>
                <?php else: ?>
                    <?php $fnColor('button', t('Button background')); $fnColor('label', t('Button text')); $fnColor('hover', t('Button hover')); ?>
                <?php endif ?>
                <p><?= t('Leave optional colours blank for automatic contrast. Check both appearances before publishing.') ?></p>
                <a href="<?= $fnEscape($sGeneral) ?>#p=design"><?= t('Change site-wide button colours') ?></a>
            </details>
            <details><summary><?= t('Layout and components') ?></summary>
                <?php $fnSelect('density'); ?>
                <p><?= t('Visual style sets the corners and shadows of buttons, cards and forms.') ?></p>
            </details>
            <details><summary><?= t('Homepage and landing pages') ?></summary>
                <?php $fnSelect('hero'); ?>
                <p><?= t('The welcome layout and cover apply to the splash homepage. Add sections below your existing content.') ?></p>
                <input type="hidden" name="design[sections]" value="<?= $fnEscape($aValues['sections']) ?>" />
                <ol id="studio-sections">
                    <?php
                    $aSections = ['intro' => t('Join the site'), 'profiles' => t('Member discovery'), 'plans' => t('Memberships')];
                    $aOrder = $aValues['sections'] === '' ? [] : explode(',', $aValues['sections']);
                    foreach (array_unique(array_merge($aOrder, array_keys($aSections))) as $sSection):
                        if ($sSection === 'plans' && !isset($aPages['payment'])) {
                            continue;
                        }
                        ?>
                        <li data-section="<?= $sSection ?>">
                            <label><input type="checkbox" <?= in_array($sSection, $aOrder, true) ? 'checked' : '' ?> />
                            <?= $aSections[$sSection] ?></label>
                            <button type="button" data-step="-1" aria-label="<?= t('Move %0% up', $aSections[$sSection]) ?>">↑</button>
                            <button type="button" data-step="1" aria-label="<?= t('Move %0% down', $aSections[$sSection]) ?>">↓</button>
                        </li>
                    <?php endforeach ?>
                </ol>
                <a href="<?= $fnEscape($sGeneral) ?>#p=general&amp;section=visitor-headings"><?= t('Edit the translated headings') ?></a>
            </details>
            <details><summary><?= t('Navigation and footer') ?></summary>
                <?php $fnSelect('navigation'); $fnSelect('footer'); ?>
            </details>
            <details><summary><?= t('Member profiles') ?></summary>
                <?php $fnSelect('profiles'); ?>
            </details>
            <details><summary><?= t('Community appearance') ?></summary>
                <p><?= t('Preview member cards, discussions, messages and plans using your enabled modules. Spacing, type and colours are shared across pages.') ?></p>
                <button type="button" data-show="browse"><?= t('Preview member search') ?></button>
                <?php if (isset($aPages['forum'])): ?><button type="button" data-show="forum"><?= t('Preview discussions') ?></button><?php endif ?>
            </details>
            <details><summary><?= t('Mobile and PWA') ?></summary>
                <?php $fnSelect('mobile'); ?>
                <?php if ($bPwa): ?>
                    <?php $fnText('short', t('Installed app name'), $sName, 12); $fnColor('chrome', t('Browser bar')); $fnColor('launch', t('App launch background')); ?>
                    <p><?= t('The app uses your brand icon. Existing installations may need a refresh or reinstall.') ?></p>
                <?php else: ?>
                    <p><?= t('Enable the PWA module to change the installed app appearance.') ?></p>
                    <?php foreach (['short', 'chrome', 'launch'] as $sKey): ?>
                        <input type="hidden" name="design[<?= $sKey ?>]" value="<?= $fnEscape($aValues[$sKey]) ?>" />
                    <?php endforeach ?>
                <?php endif ?>
            </details>
            <details><summary><?= t('Advanced settings') ?></summary>
                <label><?= t('Reset one setting') ?><select id="studio-property" class="form-control"></select></label>
                <button type="button" id="studio-reset-one"><?= t('Reset setting') ?></button>
                <button type="button" id="studio-clear"><?= t('Reset editor') ?></button>
                <button type="button" id="studio-export"><?= t('Export design') ?></button>
                <label><?= t('Import design settings') ?><input type="file" id="studio-import" accept=".json" /></label>
                <p><?= t('Transfers settings only. Local images and custom CSS stay on this site.') ?></p>
                <a href="<?= $fnEscape(Uri::get(PH7_ADMIN_MOD, 'setting', 'style')) ?>"><?= t('Custom CSS') ?></a>
                <hr />
                <p><?= t('Both actions replace the live design and discard the draft. Your original settings and theme files stay intact.') ?></p>
                <?php if ($bHistory): ?>
                    <button class="btn btn-default" name="intent" value="restore" formnovalidate><?= t('Restore previous design') ?></button>
                <?php endif ?>
                <button class="btn btn-default" name="intent" value="reset" formnovalidate><?= t('Restore original theme') ?></button>
            </details>
        </div>
        <div class="studio-preview" role="region" aria-label="<?= $fnEscape(t('Live preview')) ?>">
            <div class="studio-toolbar">
                <label><?= t('Preview page') ?>
                    <select id="studio-page" class="form-control">
                        <?php foreach ($aPages as $sPage => $sTitle): ?>
                            <option value="<?= $sPage ?>"><?= $sTitle ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label><?= t('Device') ?>
                    <select id="studio-device" class="form-control">
                        <option value="1280"><?= t('Desktop') ?></option>
                        <option value="768"><?= t('Tablet') ?></option>
                        <option value="390"><?= t('Mobile') ?></option>
                    </select>
                </label>
                <label><?= t('Preview lighting') ?>
                    <select id="studio-light" class="form-control">
                        <option value="light"><?= t('Light') ?></option>
                        <option value="dark"><?= t('Dark') ?></option>
                    </select>
                </label>
            </div>
            <div id="studio-canvas"><iframe title="<?= t('Design preview') ?>" sandbox="allow-same-origin"></iframe></div>
            <p><?= t('Theme previews use sample content. Forms, messages and purchases are inactive.') ?></p>
            <div id="studio-report" role="status" data-pairs="<?= $fnEscape(t('Button, hover, link, body, focus, border')) ?>"
                 data-warning="<?= $fnEscape(t('Review the highlighted text in this preview.')) ?>"
                 data-measured="<?= $fnEscape(t('Lowest measured text contrast')) ?>"
                 data-unknown="<?= $fnEscape(t('Review imagery, effects or transparent layers manually.')) ?>"
                 data-note="<?= t('Text and links are checked at 4.5:1. Control edges and focus indicators need 3:1.') ?>"
                 data-fixed="<?= t('Adjusted for contrast') ?>" data-check="<?= t('Contrast check') ?>"></div>
            <button type="button" id="studio-fix"><?= t('Auto-Fix Contrast') ?></button>
            <a class="sr-only sr-only-focusable" href="#studio-preset"><?= t('Return to design controls') ?></a>
            <a href="#studio-preset" class="sr-only sr-only-focusable"><?= t('Back to the design controls') ?></a>
            <noscript><?= t('Enable JavaScript to preview before publishing. You can still save a draft.') ?></noscript>
        </div>
    </div>
</form>
