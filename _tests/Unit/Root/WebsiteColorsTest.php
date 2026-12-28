<?php

/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\DesignPaletteCore;
use PH7\DesignStudioCore;
use PHPUnit\Framework\TestCase;

final class WebsiteColorsTest extends TestCase
{
    /** @var array<string,string> */
    private static array $aSettings = [];

    protected function setUp(): void
    {
        class_alias(self::class, DbConfig::class);
    }

    public function testThemeDefaultsKeepTheOriginalAppearance(): void
    {
        self::assertSame('', $this->renderColors([]));
    }

    public function testCustomButtonsIncludeLoginSignupAndTheFooterCredit(): void
    {
        $sCss = $this->renderColors([
            'buttonColor' => '#1250ac',
            'buttonTextColor' => '#ffffff',
            'buttonHoverColor' => '#000000'
        ]);

        self::assertStringContainsString('background: #1250ac', $sCss);
        self::assertStringContainsString('color: #ffffff', $sCss);
        self::assertStringContainsString('background: #000000', $sCss);
        self::assertStringContainsString(':focus-visible', $sCss);
        self::assertStringContainsString('form button[type="submit"]', $sCss);
        self::assertStringContainsString('.btn-primary', $sCss);
        self::assertStringContainsString('footer .ft_copy p a', $sCss);
        self::assertStringNotContainsString('.btn-danger', $sCss);
    }

    public function testSiteButtonsOverrideOnlyTheStudioButtonsAndRefreshTheStylesheet(): void
    {
        $aDefaults = ['button' => '#263544', 'primary' => '#b02458'];
        self::$aSettings = [];
        self::assertSame($aDefaults, DesignStudioCore::withButtons($aDefaults));
        $sDefaultVersion = DesignStudioCore::colourVersion();

        self::$aSettings = [
            'buttonColor' => '#175242',
            'buttonTextColor' => '#ffffff',
            'buttonHoverColor' => '#143228'
        ];
        $aDesign = DesignStudioCore::withButtons($aDefaults);
        self::assertSame('#175242', $aDesign['button']);
        self::assertSame('#ffffff', $aDesign['label']);
        self::assertSame('#143228', $aDesign['hover']);
        self::assertSame($aDefaults['primary'], $aDesign['primary']);
        $sCustom = DesignStudioCore::colourVersion();
        self::assertNotSame($sDefaultVersion, $sCustom);

        self::$aSettings['buttonHoverColor'] = '#112233';
        self::assertNotSame($sCustom, DesignStudioCore::colourVersion());
        self::$aSettings['buttonHoverColor'] = 'invalid';
        self::assertSame($sDefaultVersion, DesignStudioCore::colourVersion());
        self::assertSame($aDefaults, DesignStudioCore::withButtons($aDefaults));
    }

    public function testStudioUsesTheSameReadableButtonsWithoutRecolouringTheTheme(): void
    {
        $sCss = $this->renderColors([
            'buttonColor' => '#ffffaa',
            'buttonTextColor' => '#ffffff',
            'buttonHoverColor' => '#000000'
        ]);
        $aButtons = DesignStudioCore::siteButtonTokens();
        self::assertSame('#ffffaa', $aButtons['primary']);
        self::assertStringContainsString('--ph7-primary: ' . $aButtons['primary'], $sCss);
        self::assertStringContainsString('--ph7-on-primary: ' . $aButtons['on-primary'], $sCss);
        self::assertStringContainsString('--ph7-primary-dark: ' . $aButtons['primary-dark'], $sCss);
        self::assertStringNotContainsString('--ph7-brand:', $sCss);
        self::assertStringNotContainsString('--ph7-link:', $sCss);
    }

    public function testExistingLayoutsRefreshOnlyTheLocalUnversionedPalette(): void
    {
        self::$aSettings = [];
        $sUrl = PH7_RELATIVE . 'asset/css/color.css';
        $oDesign = new Design;
        ob_start();
        try {
            $oDesign->externalCssFile($sUrl);
            $oDesign->externalCssFile($sUrl . '?v=owner', 'screen');
            $oDesign->externalCssFile('https://example.org/asset/css/color.css');
            $sHtml = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        self::assertStringContainsString('href="' . $sUrl . '?v=' . DesignStudioCore::colourVersion() . '"', $sHtml);
        self::assertStringContainsString('href="' . $sUrl . '?v=owner" media="screen"', $sHtml);
        self::assertStringContainsString('href="https://example.org/asset/css/color.css"', $sHtml);
    }

    public function testPaleHomepageButtonsRetainTheirBackgroundAndReadableTextInBothStates(): void
    {
        $aColors = DesignPaletteCore::buttonColours('#ffffaa', '#ffffff', '#000000');
        self::assertSame('#ffffaa', $aColors['button']);
        foreach (['button', 'hover'] as $sKey) {
            self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($aColors[$sKey], $aColors['label']));
        }
        $sCss = $this->renderColors([
            'buttonColor' => '#ffffaa',
            'buttonTextColor' => '#ffffff',
            'buttonHoverColor' => '#000000'
        ]);
        self::assertStringContainsString('color: ' . $aColors['label'], $sCss);
        self::assertStringContainsString('background: ' . $aColors['hover'], $sCss);
        self::assertStringContainsString('color: inherit !important', $sCss);
    }

    public function testInvalidHoverColorCannotReplacePartOfTheTheme(): void
    {
        self::assertSame('', $this->renderColors([
            'buttonColor' => '#000000',
            'buttonTextColor' => '#ffffff',
            'buttonHoverColor' => 'unknown'
        ]));
    }

    public function testPartialPaletteLeavesTheThemeAndOtherOverridesIntact(): void
    {
        $sCss = $this->renderColors(['heading1Color' => '#004040', 'buttonColor' => '#183428']);
        self::assertStringContainsString('#004040', $sCss);
        self::assertStringNotContainsString('#183428', $sCss);
    }

    /** @param array<string,string> $aSettings */
    private function renderColors(array $aSettings): string
    {
        self::$aSettings = $aSettings;
        ob_start();
        try {
            require PH7_PATH_SYS . 'core/assets/css/color.cssCoreCss.php';

            return trim((string)ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public static function getSetting(string $sSetting, string $sDefault = ''): string
    {
        return self::$aSettings[$sSetting] ?? $sDefault;
    }
}
