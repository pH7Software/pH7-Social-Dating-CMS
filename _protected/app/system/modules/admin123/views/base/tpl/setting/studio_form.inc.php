<?php

namespace PH7;

use PH7\Framework\Mvc\Router\Uri;

defined('PH7') or exit('Restricted access');

$sSampleUrl = Uri::get(PH7_ADMIN_MOD, 'setting', 'sample');
$aSections = ['intro' => t('Join the site'), 'profiles' => t('Member discovery'), 'plans' => t('Memberships')];
$aOrder = $aValues['sections'] === '' ? [] : explode(',', $aValues['sections']);
$aSortedSections = array_unique(array_merge($aOrder, array_keys($aSections)));
if (!isset($aPages['payment'])) {
    $aSortedSections = array_diff($aSortedSections, ['plans']);
}
$fnEscape = static fn (string $sValue): string => htmlspecialchars($sValue, ENT_QUOTES, 'UTF-8');
$fnSelect = static function (string $sKey) use ($aOptions, $aValues, $fnEscape): void {
    [$sLabel, $aItems] = $aOptions[$sKey];
    ?>
    <label><?php echo $fnEscape($sLabel); ?>
        <select name="design[<?php echo $sKey; ?>]" class="form-control" required>
            <?php if ($sKey === 'theme' && (!isset($aItems['current']) || $aValues[$sKey] === '')) { ?>
                <option value="" disabled <?php echo $aValues[$sKey] === '' ? 'selected' : ''; ?>><?php echo t('Choose a bundled theme'); ?></option>
            <?php } ?>
            <?php foreach ($aItems as $sOption => $sCaption) { ?>
                <option value="<?php echo $sOption; ?>" <?php echo $aValues[$sKey] === $sOption ? 'selected' : ''; ?>><?php echo $fnEscape($sCaption); ?></option>
            <?php } ?>
        </select>
    </label>
    <?php
};
$fnText = static function (string $sKey, string $sLabel, string $sPlaceholder, int $iLength) use ($aValues, $fnEscape): void {
    ?>
    <label><?php echo $fnEscape($sLabel); ?>
        <input class="form-control" name="design[<?php echo $sKey; ?>]" maxlength="<?php echo $iLength; ?>"
               placeholder="<?php echo $fnEscape($sPlaceholder); ?>" value="<?php echo $fnEscape($aValues[$sKey]); ?>" />
    </label>
    <?php
};
$fnColor = static function (string $sKey, string $sTitle, string $sToken = '') use ($aValues, $fnEscape): void {
    $sHint = $sToken === '' ? '' : ' aria-describedby="studio-value-' . $sKey . '"';
    ?>
    <div class="studio-color"><span class="studio-colour-name"><?php echo $fnEscape($sTitle); ?></span>
        <span>
            <input type="color" aria-label="<?php echo $fnEscape($sTitle); ?>" data-color="<?php echo $sKey; ?>"<?php echo $sHint; ?>
                   value="<?php echo $aValues[$sKey] ?: $aValues['primary']; ?>" />
            <input type="text" name="design[<?php echo $sKey; ?>]" value="<?php echo $aValues[$sKey]; ?>"
                   aria-label="<?php echo $fnEscape($sTitle . ' ' . t('hex value')); ?>"<?php echo $sHint; ?>
                   placeholder="<?php echo $sKey === 'primary' ? '#bd245a' : t('Auto'); ?>" pattern="#[0-9a-fA-F]{6}"
                   maxlength="7" <?php echo $sKey === 'primary' ? 'required' : ''; ?> />
        </span>
        <?php if ($sToken !== '') { ?>
            <div class="studio-result">
                <button type="button" data-auto="<?php echo $sKey; ?>" aria-label="<?php echo $fnEscape(t('Use automatic colour for %0%', $sTitle)); ?>"><?php echo t('Auto'); ?></button>
                <small id="studio-value-<?php echo $sKey; ?>" data-result="<?php echo $sKey; ?>" data-token="<?php echo $sToken; ?>" data-adjusted="<?php echo $fnEscape(t('Adjusted for contrast')); ?>"></small>
            </div>
        <?php } ?>
    </div>
    <?php
};
$fnImage = static function (string $sKey, string $sTitle) use ($aValues, $fnEscape): void {
    ?>
    <label><?php echo $fnEscape($sTitle); ?><input type="file" name="<?php echo $sKey; ?>" accept="image/jpeg,image/png" /></label>
    <?php if ($aValues[$sKey]) { ?>
        <img id="studio-saved-<?php echo $sKey; ?>" src="<?php echo DesignImageCore::url($sKey, $aValues[$sKey]); ?>" width="64" alt="" />
        <label><input type="checkbox" name="remove_<?php echo $sKey; ?>" /> <?php echo t('Remove image'); ?></label>
    <?php } ?>
    <?php
};
?>
<form id="studio" data-confirm="<?php echo $fnEscape(t('Replace the live design and discard the draft?')); ?>" method="post" enctype="multipart/form-data" data-preview="<?php echo $fnEscape($sSampleUrl); ?>"
      data-preview-token="<?php echo $fnEscape($sSampleToken); ?>" data-defaults="<?php echo $fnEscape($sDefaults); ?>">
    <input type="hidden" name="security_token" value="<?php echo $fnEscape($sToken); ?>" />
    <input type="hidden" name="revision" value="<?php echo $fnEscape($sRevision); ?>" />
    <a class="studio-jump" href="#studio-page"><?php echo t('Jump to the preview'); ?></a>
    <header class="studio-toolbar">
        <div>
            <strong><?php echo $bDraft ? t('Saved draft') : ($bLive ? t('Published design') : t('Original theme')); ?></strong>
            <p id="studio-status" role="status" data-reverted="<?php echo $fnEscape(t('Restored the design you opened.')); ?>" data-changed="<?php echo t('Unpublished changes'); ?>"
               data-failed="<?php echo t('Preview unavailable. Check the fields or reload the editor.'); ?>"
               data-fix="<?php echo t('Review the updated contrast in this preview before publishing.'); ?>"
               data-import="<?php echo t('Check the theme file and use a valid design exported from this editor.'); ?>">
                <?php echo t('Save a draft to keep editing privately. Publish when ready.'); ?>
            </p>
        </div>
        <button type="button" id="studio-revert" disabled><?php echo t('Undo unsaved changes'); ?></button>
        <button class="btn btn-default" name="intent" value="draft"><?php echo t('Save draft'); ?></button>
        <button class="btn btn-primary" name="intent" value="publish"><?php echo t('Publish design'); ?></button>
    </header>
    <div class="studio-grid">
        <div class="studio-controls">
            <fieldset>
                <legend><?php echo t('Start with a look'); ?></legend>
                <?php $fnSelect('theme'); ?>
                <p><?php echo t('Default theme: %0%.', $fnEscape($sDefaultTheme)); ?></p>
                <?php if (!isset($aOptions['theme'][1]['current'])) { ?>
                    <p><?php echo t('Publishing replaces your custom layout with the selected theme. You can still change headings and button colours in General Settings without switching themes.'); ?></p>
                <?php } ?>
                <label><?php echo t('Choose a starting point'); ?>
                    <select id="studio-preset" class="form-control">
                        <option value=""><?php echo t('Keep my choices'); ?></option>
                        <option value="dating"><?php echo t('Dating · Berry'); ?></option>
                        <option value="match"><?php echo t('Matchmaking · Ink'); ?></option>
                        <option value="clubs"><?php echo t('Interest groups · Forest'); ?></option>
                        <option value="members"><?php echo t('Membership · Indigo'); ?></option>
                    </select>
                </label>
                <p><?php echo t('Try a colour and type pairing. Your site name, artwork and app settings stay in place.'); ?></p>
                <label><input type="checkbox" id="studio-include-layout" /> <?php echo t('Also replace the welcome layout and homepage sections'); ?></label>
                <?php $fnColor('primary', t('Brand colour')); ?>
                <?php $fnColor('secondary', t('Accent (optional)')); ?>
                <?php $fnSelect('style'); ?>
            </fieldset>
            <details><summary><?php echo t('Brand identity'); ?></summary>
                <p><?php echo t('Leave blank to inherit your existing name and translated slogan.'); ?></p>
                <?php $fnText('name', t('Display name'), $sName, 50); ?>
                <?php $fnText('tagline', t('Tagline'), $sTagline, 110); ?>
                <?php $fnImage('icon', t('Logo and app icon (square, at least 512 px)')); ?>
                <?php $fnImage('cover', t('Welcome background')); ?>
                <p><?php echo t('PNG or JPEG, up to 2 MB and 6 megapixels. Only upload artwork you can publish. Save the draft to optimise your images.'); ?></p>
                <a href="<?php echo $fnEscape($sGeneral); ?>#p=icon"><?php echo t('Original site name and logo'); ?></a>
            </details>
            <details><summary><?php echo t('Colours and typography'); ?></summary>
                <?php $fnSelect('mode'); ?>
                <?php $fnSelect('font'); ?>
                <?php $fnSelect('reading'); ?>
                <?php $fnSelect('contrast'); ?>
                <p><?php echo t('Leave colours on Auto to follow your brand. Studio adjusts each appearance for readability.'); ?></p>
                <button type="button" id="studio-auto-palette"><?php echo t('Use automatic colours for this palette'); ?></button>
                <?php $fnColor('page', t('Page background'), 'bg'); ?>
                <?php $fnColor('card', t('Cards and forms'), 'surface'); ?>
                <?php $fnColor('ink', t('Body text'), 'text'); ?>
                <?php $fnColor('link', t('Links'), 'link'); ?>
                <?php if ($bButtonOverride) { ?>
                    <p><?php echo t('Your site-wide button colours are active. Choose theme colours in General Settings to use this palette.'); ?></p>
                    <?php foreach (['button', 'label', 'hover'] as $sKey) { ?>
                        <input type="hidden" name="design[<?php echo $sKey; ?>]" value="<?php echo $fnEscape($aValues[$sKey]); ?>" />
                    <?php } ?>
                <?php } else { ?>
                    <?php $fnColor('button', t('Button background'));
                    $fnColor('label', t('Button text'));
                    $fnColor('hover', t('Button hover')); ?>
                <?php } ?>
                <a href="<?php echo $fnEscape($sGeneral); ?>#p=design"><?php echo t('Change site-wide button colours'); ?></a>
            </details>
            <details><summary><?php echo t('Layout and components'); ?></summary>
                <?php $fnSelect('density'); ?>
                <p><?php echo t('Visual style sets the corners and shadows of buttons, cards and forms.'); ?></p>
            </details>
            <details><summary><?php echo t('Homepage and landing pages'); ?></summary>
                <?php $fnSelect('hero'); ?>
                <?php if ($bSplash) { ?>
                    <p><?php echo t('The welcome layout and cover apply to the splash homepage.'); ?></p>
                <?php } else { ?>
                    <p><?php echo t('Your desktop homepage uses the classic layout. Preview the mobile homepage to see the welcome layout and cover.'); ?></p>
                    <button type="button" data-show="home" data-device="390"><?php echo t('Preview mobile homepage'); ?></button>
                <?php } ?>
                <p><?php echo t('Add sections below your existing content.'); ?></p>
                <input type="hidden" name="design[sections]" value="<?php echo $fnEscape($aValues['sections']); ?>" />
                <ol id="studio-sections">
                    <?php foreach ($aSortedSections as $sSection) { ?>
                        <li data-section="<?php echo $sSection; ?>">
                            <label><input type="checkbox" <?php echo in_array($sSection, $aOrder, true) ? 'checked' : ''; ?> />
                            <?php echo $aSections[$sSection]; ?></label>
                            <button type="button" data-step="-1" aria-label="<?php echo t('Move %0% up', $aSections[$sSection]); ?>">↑</button>
                            <button type="button" data-step="1" aria-label="<?php echo t('Move %0% down', $aSections[$sSection]); ?>">↓</button>
                        </li>
                    <?php } ?>
                </ol>
                <a href="<?php echo $fnEscape($sGeneral); ?>#p=general&amp;section=visitor-headings"><?php echo t('Edit the translated headings'); ?></a>
            </details>
            <details><summary><?php echo t('Navigation and footer'); ?></summary>
                <?php $fnSelect('navigation'); ?>
                <?php $fnSelect('footer'); ?>
            </details>
            <details><summary><?php echo t('Member profiles'); ?></summary>
                <?php $fnSelect('profiles'); ?>
            </details>
            <details><summary><?php echo t('Community appearance'); ?></summary>
                <p><?php echo t('Preview member cards, discussions, messages and plans using your enabled modules. Spacing, type and colours are shared across pages.'); ?></p>
                <button type="button" data-show="browse"><?php echo t('Preview member search'); ?></button>
                <?php if (isset($aPages['forum'])) { ?><button type="button" data-show="forum"><?php echo t('Preview discussions'); ?></button><?php } ?>
            </details>
            <details><summary><?php echo t('Mobile and PWA'); ?></summary>
                <?php $fnSelect('mobile'); ?>
                <?php if ($bPwa) { ?>
                    <?php $fnText('short', t('Installed app name'), $sName, 12);
                    $fnColor('chrome', t('Browser bar'));
                    $fnColor('launch', t('App launch background')); ?>
                    <figure id="studio-app" hidden>
                        <figcaption><?php echo t('Installed app preview'); ?></figcaption>
                        <div class="studio-launch">
                            <div class="studio-bar"></div>
                            <img alt="" width="60" height="60" hidden />
                        </div>
                        <strong></strong>
                        <small></small>
                    </figure>
                    <p><?php echo t('This is a sample. The device controls the launch screen.'); ?> <?php echo t('The app uses your brand icon. Existing installations may need a refresh or reinstall.'); ?></p>
                <?php } else { ?>
                    <p><?php echo t('Enable the PWA module to change the installed app appearance.'); ?></p>
                    <?php foreach (['short', 'chrome', 'launch'] as $sKey) { ?>
                        <input type="hidden" name="design[<?php echo $sKey; ?>]" value="<?php echo $fnEscape($aValues[$sKey]); ?>" />
                    <?php } ?>
                <?php } ?>
            </details>
            <details><summary><?php echo t('Advanced settings'); ?></summary>
                <label><?php echo t('Reset one setting'); ?><select id="studio-property" class="form-control"></select></label>
                <button type="button" id="studio-reset-one"><?php echo t('Reset setting'); ?></button>
                <button type="button" id="studio-clear"><?php echo t('Reset editor'); ?></button>
                <button type="button" id="studio-export"><?php echo t('Export design'); ?></button>
                <label><?php echo t('Import design settings'); ?><input type="file" id="studio-import" accept=".json" /></label>
                <p><?php echo t('Transfers settings only. Local images and custom CSS stay on this site.'); ?></p>
                <a href="<?php echo $fnEscape(Uri::get(PH7_ADMIN_MOD, 'setting', 'style')); ?>"><?php echo t('Custom CSS'); ?></a>
                <hr />
                <p><?php echo t('Both actions replace the live design and discard the draft. Your original settings and theme files stay intact.'); ?></p>
                <?php if ($bHistory) { ?>
                    <button class="btn btn-default" name="intent" value="restore" formnovalidate><?php echo t('Restore previous design'); ?></button>
                <?php } ?>
                <button class="btn btn-default" name="intent" value="reset" formnovalidate><?php echo t('Restore original theme'); ?></button>
            </details>
        </div>
        <div class="studio-preview" role="region" aria-label="<?php echo $fnEscape(t('Live preview')); ?>">
            <div class="studio-toolbar">
                <label><?php echo t('Preview page'); ?>
                    <select id="studio-page" class="form-control">
                        <?php foreach ($aPages as $sPage => $sTitle) { ?>
                            <option value="<?php echo $sPage; ?>"><?php echo $sTitle; ?></option>
                        <?php } ?>
                    </select>
                </label>
                <label><?php echo t('Device'); ?>
                    <select id="studio-device" class="form-control">
                        <option value="1280"><?php echo t('Desktop'); ?></option>
                        <option value="768"><?php echo t('Tablet'); ?></option>
                        <option value="390"><?php echo t('Mobile'); ?></option>
                    </select>
                </label>
                <label><?php echo t('Preview lighting'); ?>
                    <select id="studio-light" class="form-control">
                        <option value="light"><?php echo t('Light'); ?></option>
                        <option value="dark"><?php echo t('Dark'); ?></option>
                    </select>
                </label>
            </div>
            <div id="studio-canvas"><iframe title="<?php echo t('Design preview'); ?>" sandbox="allow-same-origin"></iframe></div>
            <p><?php echo t('Theme previews use sample content. Forms, messages and purchases are inactive.'); ?></p>
            <div id="studio-report" role="status"
                 data-check="<?php echo $fnEscape(t('Generated palette')); ?>"
                 data-warning="<?php echo $fnEscape(t('Check highlighted text and controls in this preview.')); ?>"
                 data-edge="<?php echo $fnEscape(t('Lowest measured control edge contrast')); ?>"
                 data-measured="<?php echo $fnEscape(t('Lowest measured text contrast')); ?>"
                 data-unknown="<?php echo $fnEscape(t('Review imagery, effects or transparent layers manually.')); ?>"
                 data-note="<?php echo t('Normal text needs 4.5:1. Large text, control edges and focus indicators need 3:1.'); ?>"
                 data-fixed="<?php echo t('Adjusted for contrast'); ?>"></div>
            <button type="button" id="studio-fix" disabled aria-describedby="studio-report"><?php echo t('Auto-Fix Contrast'); ?></button>
            <details id="studio-palette" data-below="<?php echo $fnEscape(t('Below target')); ?>" hidden>
                <summary><?php echo t('Compare light and dark colours'); ?></summary>
                <p><?php echo t('These are the generated colours. Check the preview above for the effect of images and theme styles.'); ?></p>
                <table>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo t('Colour pair'); ?></th>
                            <th scope="col"><?php echo t('Light'); ?></th>
                            <th scope="col"><?php echo t('Dark'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ([
                            [t('Button text'), 'on-primary', 'primary'],
                            [t('Button on hover'), 'on-primary', 'primary-dark'],
                            [t('Page link'), 'link', 'bg'],
                            [t('Card link'), 'link', 'surface'],
                            [t('Page link on hover'), 'link-hover', 'bg'],
                            [t('Card link on hover'), 'link-hover', 'surface'],
                            [t('Page text'), 'text', 'bg'],
                            [t('Card text'), 'text', 'surface'],
                            [t('Page caption'), 'text-muted', 'bg'],
                            [t('Card caption'), 'text-muted', 'surface'],
                            [t('Disabled text'), 'disabled', 'surface'],
                            [t('Confirmation'), 'success', 'surface'],
                            [t('Warning'), 'warning', 'surface'],
                            [t('Error'), 'error', 'surface'],
                            [t('Keyboard focus'), 'focus', 'surface'],
                            [t('Field border'), 'border', 'surface']
                        ] as [$sLabel, $sInk, $sPaper]) { ?>
                            <?php $sTarget = in_array($sInk, ['focus', 'border'], true) ? '3' : '4.5'; ?>
                            <tr data-target="<?php echo $sTarget; ?>" data-ink="<?php echo $sInk; ?>" data-paper="<?php echo $sPaper; ?>">
                                <th scope="row">
                                    <?php echo $fnEscape($sLabel); ?>
                                    <small><?php echo t('Target %0%:1', $sTarget); ?></small>
                                </th>
                                <td></td><td></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </details>
            <a class="studio-back" href="#studio-preset"><?php echo t('Return to design controls'); ?></a>
            <noscript><?php echo t('Enable JavaScript to preview before publishing. You can still save a draft.'); ?></noscript>
        </div>
    </div>
</form>
