<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Cache\Cache;
use PH7\Framework\Mvc\Model\DbConfig;

/** Only these settings cross the boundary between the editor and public templates. */
final class DesignStudioCore
{
    public const SPLASH_THEME = 0;
    public const SPLASH_VIDEO = 1;
    public const SPLASH_PHOTO = 2;

    public const THEMES = ['base', 'cartoon', 'datelove', 'premium', 'zendate'];
    public const DEFAULTS = [
        'theme' => 'current', 'primary' => '#bd245a', 'secondary' => '',
        'style' => 'rounded', 'mode' => 'system', 'font' => 'system', 'reading' => 'theme', 'density' => 'normal',
        'page' => '', 'card' => '', 'ink' => '', 'link' => '',
        'button' => '', 'label' => '', 'hover' => '', 'hero' => 'classic', 'sections' => '',
        'navigation' => 'standard', 'footer' => 'standard', 'profiles' => 'rounded',
        'mobile' => 'normal', 'contrast' => 'theme', 'name' => '', 'tagline' => '', 'short' => '',
        'chrome' => '', 'launch' => '', 'icon' => '', 'cover' => '',
    ];
    private const OPTIONS = [
        'theme' => ['current', ...self::THEMES], 'style' => ['rounded', 'square', 'soft'],
        'reading' => ['theme', 'relaxed', 'large'],
        'font' => ['system', 'serif', 'humanist'], 'mode' => ['system', 'light', 'dark'],
        'density' => ['compact', 'normal', 'airy'], 'navigation' => ['standard', 'flow'],
        'hero' => ['classic', 'center', 'join'], 'footer' => ['standard', 'columns'],
        'profiles' => ['rounded', 'square', 'circle'], 'mobile' => ['normal', 'roomy'],
        'contrast' => ['theme', 'solid'],
    ];

    private static ?array $aLive = null;

    /** @return array<string,string> */
    public static function validate(array $aInput): array
    {
        if (array_diff_key($aInput, self::DEFAULTS)) {
            throw new \InvalidArgumentException('Unknown design field.');
        }

        $aValues = $aInput + self::DEFAULTS;
        foreach ($aValues as $sKey => $sValue) {
            if (!is_string($sValue)) {
                throw new \InvalidArgumentException('Invalid entry.');
            }
            if (isset(self::OPTIONS[$sKey])) {
                $bValid = in_array($sValue, self::OPTIONS[$sKey], true);
            } elseif (in_array($sKey, ['name', 'tagline', 'short'], true)) {
                $iLimit = ['name' => 50, 'tagline' => 110, 'short' => 12][$sKey];
                $bValid = mb_strlen($sValue) <= $iLimit && preg_match('/^[^<>{}\p{Cc}]*$/uD', $sValue);
            } elseif ($sKey === 'sections') {
                $aSections = $sValue === '' ? [] : explode(',', $sValue);
                $bValid = !array_diff($aSections, ['intro', 'profiles', 'plans'])
                    && $aSections === array_unique($aSections);
            } elseif (in_array($sKey, ['icon', 'cover'], true)) {
                $bValid = $sValue === '' || preg_match('/^[a-f0-9]{64}$/D', $sValue);
            } else {
                $bValid = ($sKey !== 'primary' && $sValue === '') || preg_match('/^#[0-9a-f]{6}$/iD', $sValue);
            }
            if (!$bValid) {
                throw new \InvalidArgumentException('Invalid design field: ' . $sKey);
            }
        }

        return $aValues;
    }

    /** @return array<string,string> */
    public static function live(): array
    {
        if (self::$aLive === null) {
            $oCache = (new Cache())->start(DbConfig::CACHE_GROUP, 'studioLive', DbConfig::CACHE_TIME);
            $aLive = $oCache->get();
            if (!is_array($aLive)) {
                $aLive = DesignStoreCore::read('live');
                $oCache->put($aLive);
            }
            // A persisted cache entry can predate a newly introduced optional control.
            self::$aLive = $aLive ? ($aLive + self::DEFAULTS) : [];
        }

        return self::$aLive;
    }

    public static function refresh(): void
    {
        self::$aLive = null;
    }

    /** General Settings remains the single site-wide button override, even after publishing. */
    public static function withButtons(array $aDesign): array
    {
        return self::siteButtons() + $aDesign;
    }

    /**
     * Scope the site colours to buttons. Studio also uses its primary colour for
     * badges, checkbox accents and other surfaces that should retain the theme.
     *
     * @return array<string,string>
     */
    public static function siteButtonTokens(): array
    {
        $aColors = self::siteButtons();
        if (!$aColors) {
            return [];
        }
        $aButtons = DesignPaletteCore::buttonColours($aColors['button'], $aColors['label'], $aColors['hover']);

        return [
            'primary' => $aButtons['button'],
            'on-primary' => $aButtons['label'],
            'primary-dark' => $aButtons['hover']
        ];
    }

    /** Invalidate the browser's CSS cache when any of the three admin colours changes. */
    public static function colourVersion(): string
    {
        return substr(hash('sha256', 'buttons-v2,' . implode(',', self::siteButtons())), 0, 12);
    }

    public static function theme(string $sDefault): string
    {
        $sTheme = self::live()['theme'] ?? 'current';

        return $sTheme !== 'current' && is_file(PH7_PATH_TPL . $sTheme . '/config/config.ini') ? $sTheme : $sDefault;
    }

    public static function visitor(): array
    {
        if (AdminCore::isAdminPanel() || !in_array(PH7_TPL_NAME, self::THEMES, true)) {
            return [];
        }

        return self::live();
    }

    /** @return array{chrome:string,launch:string} */
    public static function appColours(array $aDesign): array
    {
        return [
            'chrome' => $aDesign['chrome'] ?: $aDesign['primary'],
            'launch' => $aDesign['launch'] ?: DesignPaletteCore::tokens($aDesign, $aDesign['mode'] === 'dark')['bg']
        ];
    }

    public static function icon(int $iSize = 0): string
    {
        $sIcon = self::live()['icon'] ?? '';

        return $sIcon === '' ? '' : DesignImageCore::url('icon', $sIcon, $iSize);
    }

    public static function sections(array $aDesign, bool $bPayment): void
    {
        if (!$aDesign || $aDesign['sections'] === '') {
            return;
        }
        $aSections = [
            'intro' => [t('Create your profile'), t('Choose how you introduce yourself to the community.'), 'user', 'signup', 'step1'],
            'profiles' => [t('Discover members'), t('Browse the community and find someone to connect with.'), 'user', 'browse', 'index'],
            'plans' => [t('Membership plans'), t('Explore what each membership includes.'), 'payment', 'main', 'membership'],
        ];
        echo '<div class="studio-sections">';
        foreach (explode(',', $aDesign['sections']) as $sItem) {
            if ($sItem === 'plans' && !$bPayment) {
                continue;
            }
            [$sName, $sDetail, $sModule, $sController, $sAction] = $aSections[$sItem];
            $sLink = Framework\Mvc\Router\Uri::get($sModule, $sController, $sAction);
            echo '<section><h2><a href="', htmlspecialchars($sLink, ENT_QUOTES), '">', escape($sName),
            '</a></h2><p>', escape($sDetail), '</p></section>';
        }
        echo '</div>';
    }

    public static function stylesheetVersion(): int
    {
        return (int)filemtime(PH7_PATH_STATIC . 'css/studio.css');
    }

    public static function head(): void
    {
        $aDesign = self::visitor();
        if (!$aDesign) {
            return;
        }

        echo '<link rel="stylesheet" href="', PH7_URL_STATIC, 'css/studio.css?v=', self::stylesheetVersion(), '" />';
        echo '<style>', self::css($aDesign), '</style>';
        if ($aDesign['icon']) {
            echo '<link rel="icon" type="image/png" sizes="32x32" href="', self::icon(32), '" />';
            echo '<link rel="apple-touch-icon" sizes="180x180" href="', self::icon(180), '" />';
        }
    }

    public static function bodyClass(array $aDesign): string
    {
        if (!$aDesign) {
            return '';
        }
        $aClasses = ['ph7-studio'];
        foreach (['hero', 'navigation', 'footer', 'mobile', 'contrast'] as $sKey) {
            $aClasses[] = 'studio-' . $sKey . '-' . $aDesign[$sKey];
        }

        if (($aDesign['reading'] ?? 'theme') !== 'theme') {
            $aClasses[] = 'studio-reading-' . $aDesign['reading'];
        }

        foreach (['icon', 'cover'] as $sKey) {
            if (!empty($aDesign[$sKey])) {
                $aClasses[] = 'studio-with-' . $sKey;
            }
        }

        return implode(' ', $aClasses);
    }

    public static function css(array $aDesign): string
    {
        $aDesign = self::validate($aDesign);
        $sFont = [
            'system' => 'system-ui, sans-serif',
            'serif' => 'Georgia, serif',
            'humanist' => '"Trebuchet MS", Verdana, sans-serif'
        ][$aDesign['font']];
        $iRadius = ['square' => 2, 'rounded' => 12, 'soft' => 22][$aDesign['style']];
        $iGap = ['compact' => 10, 'normal' => 16, 'airy' => 24][$aDesign['density']];
        $sShadow = ['square' => 'none', 'rounded' => '0 3px 12px #0001', 'soft' => '0 8px 28px #0002'][$aDesign['style']];
        $sRadius = ['square' => '0', 'circle' => '50%', 'rounded' => $iRadius . 'px'][$aDesign['profiles']];
        $sCss = 'html:root{--ph7-font:' . $sFont . ';--ph7-radius:' . $iRadius . 'px;--ph7-radius-pill:' .
            ($aDesign['style'] === 'soft' ? 999 : $iRadius) . 'px;--ph7-radius-sm:' . intdiv($iRadius, 2) .
            'px;--ph7-radius-lg:' . ($iRadius + 4) . 'px;--ph7-gap:' . $iGap .
            'px;--ph7-avatar:' . $sRadius . ';--ph7-shadow:' . $sShadow . ';--ph7-shadow-sm:' . $sShadow .
            ';--ph7-gradient:var(--ph7-primary)}';

        foreach ([false, true] as $bDark) {
            $sScheme = $bDark ? 'dark' : 'light';
            if (!in_array($aDesign['mode'], ['system', $sScheme], true)) {
                continue;
            }
            $sRules = 'html:root{color-scheme:' . $sScheme . ';';
            foreach (DesignPaletteCore::tokens($aDesign, $bDark) as $sToken => $sValue) {
                $sRules .= '--ph7-' . $sToken . ':' . $sValue . ';';
            }
            $sRules .= '}';
            $sCss .= $bDark && $aDesign['mode'] === 'system' ? '@media(prefers-color-scheme:dark){' . $sRules . '}' : $sRules;
        }

        foreach (['icon', 'cover'] as $sKey) {
            if ($aDesign[$sKey]) {
                $sCss .= 'body.ph7-studio{--ph7-' . $sKey . '-image:url("' . DesignImageCore::url($sKey, $aDesign[$sKey]) . '")}';
            }
        }

        return $sCss;
    }

    /** @return array<string,string> */
    private static function siteButtons(): array
    {
        $sBackground = DbConfig::getSetting('buttonColor', '');
        if ($sBackground === '') {
            return [];
        }
        $aColors = [
            'button' => $sBackground,
            'label' => DbConfig::getSetting('buttonTextColor', ''),
            'hover' => DbConfig::getSetting('buttonHoverColor', ''),
        ];
        foreach ($aColors as $sColor) {
            if (!preg_match('/^#[0-9a-f]{6}$/iD', $sColor)) {
                return [];
            }
        }

        return $aColors;
    }
}
