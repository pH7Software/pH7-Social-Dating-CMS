<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\DesignImageCore;
use PH7\DesignPaletteCore;
use PH7\DesignStudioCore;
use PHPUnit\Framework\TestCase;

final class DesignStudioTest extends TestCase
{
    public function testContrastUsesLinearizedRgb(): void
    {
        self::assertEqualsWithDelta(21.0, DesignPaletteCore::contrast('#000000', '#ffffff'), 0.000001);
        self::assertEqualsWithDelta(0.2126, DesignPaletteCore::luminance('#ff0000'), 0.000001);
        self::assertLessThan(4.5, DesignPaletteCore::contrast('#777777', '#ffffff'));
        self::assertSame('#767676', DesignPaletteCore::readable('#777777', ['#ffffff']));
    }

    public function testPaletteHasACommonForegroundAcrossEveryButtonState(): void
    {
        foreach (['#000000', '#ffffff', '#808080', '#ffee00', '#de4466', '#28dcaa', '#010035', '#3f6188'] as $sColor) {
            foreach ([false, true] as $bDark) {
                $aDesign = ['primary' => $sColor, 'label' => $sColor, 'button' => $sColor] + DesignStudioCore::DEFAULTS;
                $aTokens = DesignPaletteCore::tokens($aDesign, $bDark);
                self::assertSame($sColor, $aTokens['brand']);
                self::assertSame($aTokens, DesignPaletteCore::tokens($aDesign, $bDark));
                foreach (['bg', 'surface'] as $sSurface) {
                    foreach (['text', 'text-muted', 'link', 'link-hover', 'error', 'success', 'warning', 'disabled'] as $sKey) {
                        self::assertGreaterThanOrEqual(
                            4.5,
                            DesignPaletteCore::contrast($aTokens[$sKey], $aTokens[$sSurface]),
                            $sSurface . ' / ' . $sKey
                        );
                    }
                    foreach (['border', 'focus', 'primary', 'primary-dark'] as $sKey) {
                        self::assertGreaterThanOrEqual(3, DesignPaletteCore::contrast($aTokens[$sKey], $aTokens[$sSurface]));
                    }
                }
                foreach (['primary', 'primary-dark'] as $sKey) {
                    self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($aTokens['on-primary'], $aTokens[$sKey]));
                }
            }
        }
    }

    public function testHoverCanRequireTheOppositeForegroundNearMidGrey(): void
    {
        $sLabel = DesignPaletteCore::readable('#000000', ['#767676', '#000000']);
        self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($sLabel, '#767676'));
        self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($sLabel, '#000000'));
    }

    public function testSurfaceOverridesPreservePassingChoicesAndCorrectBothAppearances(): void
    {
        $aDesign = DesignStudioCore::validate([
            'page' => '#fef7e4', 'card' => '#fffdf9', 'ink' => '#342314', 'link' => '#693313'
        ]);
        $aLight = DesignPaletteCore::tokens($aDesign, false);
        self::assertSame('#fef7e4', $aLight['bg']);
        self::assertSame('#fffdf9', $aLight['surface']);
        self::assertSame('#342314', $aLight['text']);
        self::assertSame('#693313', $aLight['link']);
        self::assertSame('#fef7e4', DesignStudioCore::appColours($aDesign)['launch']);

        foreach (['#000000', '#777777', '#767676', '#ffef00', '#ffffff'] as $sColour) {
            foreach ([false, true] as $bDark) {
                $aInput = ['page' => $sColour, 'card' => '#767676', 'ink' => $sColour, 'link' => '#767676',
                    'button' => '#767676', 'hover' => '#000000'] + $aDesign;
                $aPalette = DesignPaletteCore::tokens($aInput, $bDark);
                foreach (['bg', 'surface'] as $sPaper) {
                    foreach (['text', 'text-muted', 'link', 'link-hover', 'success', 'warning', 'error'] as $sKey) {
                        self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($aPalette[$sPaper], $aPalette[$sKey]));
                    }
                    foreach (['border', 'focus'] as $sKey) {
                        self::assertGreaterThanOrEqual(3, DesignPaletteCore::contrast($aPalette[$sPaper], $aPalette[$sKey]));
                    }
                }
                foreach (['primary', 'primary-dark'] as $sKey) {
                    self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($aPalette['on-primary'], $aPalette[$sKey]));
                }
            }
        }
    }

    public function testOlderDesignsRetainAutomaticSurfaces(): void
    {
        $aLegacy = array_diff_key(DesignStudioCore::DEFAULTS, array_flip(['page', 'card', 'ink', 'link']));
        foreach ([false, true] as $bDark) {
            self::assertSame(
                DesignPaletteCore::tokens($aLegacy, $bDark),
                DesignPaletteCore::tokens(DesignStudioCore::validate($aLegacy), $bDark)
            );
        }
    }

    public function testUntrustedValuesAreRejectedBeforeRendering(): void
    {
        foreach ([
            ['page' => '#fff;'], ['card' => '#111111!important'], ['link' => 'url(x)'], ['ink' => ['#ffffff']],
            ['primary' => '#fff'], ['primary' => "#abcdef\n"], ['secondary' => 'var(--ph7-brand)'],
            ['short' => ['malformed']], ['tagline' => '</style>'], ['name' => '{php}'],
            ['contrast' => 'solid other-class'], ['theme' => '../base'], ['button' => 'red;position:fixed'], ['cover' => 'url(abc)'],
            ['icon' => 'x.svg'], ['sections' => 'intro,profiles,intro'], ['sections' => 'custom'],
            ['mode' => 'dusk'], ['text' => 'expression()'], ['font' => 'system;color:red']
        ] as $aInput) {
            try {
                DesignStudioCore::css($aInput);
                self::fail('Accepted untrusted studio value for ' . array_key_first($aInput));
            } catch (\InvalidArgumentException $oError) {
                self::assertNotEmpty($oError->getMessage());
            }
        }
    }

    public function testThemeAndPageDefaultsAreExplicit(): void
    {
        self::assertSame('', DesignStudioCore::bodyClass([]));
        self::assertSame(DesignStudioCore::DEFAULTS, DesignStudioCore::validate([]));
        self::assertSame('profiles,intro', DesignStudioCore::validate(['sections' => 'profiles,intro'])['sections']);
        self::assertSame('', DesignStudioCore::validate(['sections' => ''])['sections']);
        self::assertStringContainsString('@media(prefers-color-scheme:dark)', DesignStudioCore::css([]));
        self::assertStringNotContainsString('@media', DesignStudioCore::css(['mode' => 'light']));
        self::assertStringContainsString('color-scheme:dark', DesignStudioCore::css(['mode' => 'dark']));
        self::assertStringNotContainsString('Unique owner', DesignStudioCore::css(['name' => 'Unique owner']));
    }

    public function testTheDefaultLayoutPreservesTheExistingHomepage(): void
    {
        self::assertSame('classic', DesignStudioCore::DEFAULTS['hero']);
        self::assertSame('', DesignStudioCore::DEFAULTS['sections']);
        self::assertSame('current', DesignStudioCore::DEFAULTS['theme']);
        foreach (DesignStudioCore::THEMES as $sTheme) {
            self::assertFileExists(dirname(__DIR__, 3) . '/templates/themes/' . $sTheme . '/config/config.ini');
        }
    }

    public function testOlderSettingsKeepTheirReadingSizeUnlessAnOwnerOptsIn(): void
    {
        $aDesign = DesignStudioCore::validate(['primary' => '#251a40']);
        self::assertSame('theme', $aDesign['reading']);
        self::assertStringNotContainsString('studio-reading-', DesignStudioCore::bodyClass($aDesign));
        foreach (['relaxed', 'large'] as $sSize) {
            $aUpdated = DesignStudioCore::validate(['reading' => $sSize] + $aDesign);
            self::assertStringContainsString('studio-reading-' . $sSize, DesignStudioCore::bodyClass($aUpdated));
        }
        $this->expectException(\InvalidArgumentException::class);
        DesignStudioCore::validate(['reading' => '999px']);
    }

    public function testAppPreviewUsesTheManifestDefaultsAndExplicitOverrides(): void
    {
        foreach (['system', 'light', 'dark'] as $sMode) {
            $aDesign = DesignStudioCore::validate(['mode' => $sMode, 'primary' => '#251a40']);
            self::assertSame([
                'chrome' => '#251a40',
                'launch' => DesignPaletteCore::tokens($aDesign, $sMode === 'dark')['bg']
            ], DesignStudioCore::appColours($aDesign));
        }

        $aOverrides = ['chrome' => '#123456', 'launch' => '#e4e5ff'];
        self::assertSame($aOverrides, DesignStudioCore::appColours(DesignStudioCore::validate($aOverrides)));
    }

    public function testOldDesignsOnlyGetOpaqueBackgroundsWhenRequested(): void
    {
        $aPrevious = DesignStudioCore::validate(['primary' => '#112233']);
        self::assertSame('theme', $aPrevious['contrast']);
        self::assertStringNotContainsString('studio-contrast-solid', DesignStudioCore::bodyClass($aPrevious));
        $aReadable = DesignStudioCore::validate(['contrast' => 'solid'] + $aPrevious);
        self::assertStringContainsString('studio-contrast-solid', DesignStudioCore::bodyClass($aReadable));
        self::assertSame(DesignStudioCore::css($aPrevious), DesignStudioCore::css($aReadable));
    }

    public function testCustomHoverAndLabelAreCheckedTogether(): void
    {
        $aDesign = ['button' => '#123456', 'label' => '#ffffff', 'hover' => '#001122'] + DesignStudioCore::DEFAULTS;
        $aPalette = DesignPaletteCore::tokens($aDesign, false);
        self::assertSame('#123456', $aPalette['primary']);
        self::assertSame('#ffffff', $aPalette['on-primary']);
        self::assertSame('#001122', $aPalette['primary-dark']);
        $aDesign['hover'] = '#ffffaa';
        $aPalette = DesignPaletteCore::tokens($aDesign, false);
        self::assertGreaterThanOrEqual(4.5, DesignPaletteCore::contrast($aPalette['on-primary'], $aPalette['primary-dark']));
    }

    public function testSavedArtworkUsesTheSameLayoutAsLocalFiles(): void
    {
        if (!defined('PH7_DATA')) {
            define('PH7_DATA', 'data/');
        }
        $aDesign = DesignStudioCore::DEFAULTS;
        foreach (['icon', 'cover'] as $sKey) {
            $sHash = hash('sha256', $sKey);
            $aDesign[$sKey] = $sHash;
            self::assertStringContainsString('studio-with-' . $sKey, DesignStudioCore::bodyClass($aDesign));
            self::assertStringContainsString(
                '--ph7-' . $sKey . '-image:url("' . DesignImageCore::url($sKey, $sHash) . '")',
                DesignStudioCore::css($aDesign)
            );
            $aDesign[$sKey] = '';
            self::assertStringNotContainsString('studio-with-' . $sKey, DesignStudioCore::bodyClass($aDesign));
            self::assertSame(DesignStudioCore::css([]), DesignStudioCore::css($aDesign));
        }
    }

    public function testIconIsDecodedAndResizedForEachDevice(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD is required for image uploads.');
        }
        $sDir = sys_get_temp_dir() . '/studio-' . bin2hex(random_bytes(8)) . '/';
        self::assertTrue(mkdir($sDir));
        try {
            ob_start();
            imagepng(imagecreatetruecolor(640, 640));
            $sPng = ob_get_clean();
            $sHash = DesignImageCore::store('icon', $sPng . 'original metadata', $sDir);
            foreach ([512, 192, 180, 32] as $iWidth) {
                $sFile = $sDir . DesignImageCore::path('icon', $sHash, $iWidth === 512 ? 0 : $iWidth);
                self::assertSame([$iWidth, $iWidth, IMAGETYPE_PNG], array_slice(getimagesize($sFile), 0, 3));
                self::assertStringNotContainsString('original metadata', file_get_contents($sFile));
            }
        } finally {
            foreach (glob($sDir . 'studio/*.png') as $sPath) {
                unlink($sPath);
            }
            if (is_dir($sDir . 'studio')) {
                rmdir($sDir . 'studio');
            }
            rmdir($sDir);
        }
    }

    public function testUnexpectedIconDimensionsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DesignImageCore::path('icon', str_repeat('a', 64), 31);
    }

    public function testImagePathsRequireASafeHash(): void
    {
        self::assertSame('studio/icon-' . str_repeat('a', 64) . '-192.png', DesignImageCore::path('icon', str_repeat('a', 64), 192));
        $this->expectException(\InvalidArgumentException::class);
        DesignImageCore::path('icon', '../icon');
    }
}
