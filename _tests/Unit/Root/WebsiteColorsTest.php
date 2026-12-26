<?php

/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\Framework\Mvc\Model\DbConfig;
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
