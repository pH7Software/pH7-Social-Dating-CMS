<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2018-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Core / Asset / Css
 */

namespace PH7;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Mvc\Model\DbConfig;

$sBackgroundColor = DbConfig::getSetting('backgroundColor');
$sTextColor = DbConfig::getSetting('textColor');
$sHeading1Color = DbConfig::getSetting('heading1Color');
$sHeading2Color = DbConfig::getSetting('heading2Color');
$sHeading3Color = DbConfig::getSetting('heading3Color');
$sLinkColor = DbConfig::getSetting('linkColor');
$sFooterLinkColor = DbConfig::getSetting('footerLinkColor');
$sLinkHoverColor = DbConfig::getSetting('linkHoverColor');

if (!empty($sBackgroundColor)) {
    printf('body {background-color: %s !important; background-image: none !important}', $sBackgroundColor);
}

if (!empty($sTextColor)) {
    printf('body {color: %s !important}', $sTextColor);
}

if (!empty($sHeading1Color)) {
    printf('h1 {color: %s !important}h1.red3 {-webkit-text-fill-color: currentColor}', $sHeading1Color);
}

if (!empty($sHeading2Color)) {
    printf('h2, #promo_text h2 {color: %s !important}', $sHeading2Color);
}

if (!empty($sHeading3Color)) {
    printf('h3 {color: %s !important}', $sHeading3Color);
}

if (!empty($sLinkColor)) {
    printf('a, #promo_text a, #form_login_user .bt_login_forgot a {color: %s !important}', $sLinkColor);
}

if (!empty($sFooterLinkColor)) {
    printf('footer a, footer .bottom_nav > a, footer .ft_dm .dropdown_item_css a.dropdown_item {color: %s !important}', $sFooterLinkColor);
}

if (!empty($sLinkHoverColor)) {
    printf(
        'a:is(:hover, :active, :focus-visible), #promo_text a:hover, #form_login_user .bt_login_forgot a:hover, ' .
        'footer .bottom_nav > a:hover, footer .ft_dm .dropdown_item_css a.dropdown_item:hover {color: %s !important}',
        $sLinkHoverColor
    );
}

// Keep the theme's gradient and form styles until the owner chooses a complete palette.
$sButtonColor = DbConfig::getSetting('buttonColor', '');
if ($sButtonColor !== '') {
    $sButtonText = DbConfig::getSetting('buttonTextColor', '');
    $sButtonHover = DbConfig::getSetting('buttonHoverColor', '');
    if (preg_match('/^#[0-9a-f]{6}$/iD', $sButtonColor)
        && preg_match('/^#[0-9a-f]{6}$/iD', $sButtonText)
        && preg_match('/^#[0-9a-f]{6}$/iD', $sButtonHover)
    ) {
        $aButtons = DesignPaletteCore::buttonColours($sButtonColor, $sButtonText, $sButtonHover);
        $sButtons = 'body :is(.btn-primary, .btn-success, form button[type="submit"]:not(.btn), footer .ft_copy p a)';
        // General Settings works on the original layout even without the Studio stylesheet.
        echo 'body:not(.ph7-studio) footer .ft_copy p a {display: inline-flex; align-items: center; ' .
            'min-height: 36px; padding: .3em .8em; margin-inline-start: .25em; border-radius: 999px; ' .
            'font-weight: 600; text-decoration: none}';
        printf(
            '%s {background: %s !important; border-color: %s !important; color: %s !important; text-shadow: none; filter: none !important}',
            $sButtons,
            $sButtonColor,
            $sButtonColor,
            $aButtons['label']
        );
        printf('%s :is(strong, span, i) {color: inherit !important}', $sButtons);
        printf(
            '%s:is(:hover, :focus-visible, :active):not(:disabled):not(.disabled) ' .
            '{background: %s !important; border-color: %s !important; filter: none}',
            $sButtons,
            $aButtons['hover'],
            $aButtons['hover']
        );
    }
}
