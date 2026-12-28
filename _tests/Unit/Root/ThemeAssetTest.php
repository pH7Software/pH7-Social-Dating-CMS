<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Root
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use DOMDocument;
use PH7\Framework\Mvc\Router\FrontController;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

final class ThemeAssetTest extends TestCase
{
    private const SHARED_LAYOUT_ASSETS = [
        'design_system.css',
        'menu.css',
        'menu_inverse.css'
    ];

    public function testThemeAssetsMatchTheInstalledBootstrapVersion(): void
    {
        $sRoot = dirname(PH7_PATH_PROTECTED);
        $sVersion = \Composer\InstalledVersions::getPrettyVersion('twbs/bootstrap');
        self::assertNotNull($sVersion);

        foreach (['css/bootstrap.css', 'js/bootstrap.js'] as $sPath) {
            $sHeader = file_get_contents($sRoot . '/static/' . $sPath, false, null, 0, 200);
            self::assertIsString($sHeader);
            self::assertStringContainsString('v' . ltrim($sVersion, 'v') . ' ', $sHeader, $sPath);
        }
    }

    public function testDropdownPanelsDoNotClipNestedNavigation(): void
    {
        $sCss = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/templates/themes/base/css/design_system.css');
        self::assertIsString($sCss);
        self::assertSame(1, preg_match('/^\.dropdown-menu\s*\{([^}]+)\}/m', $sCss, $aMatches));
        self::assertStringContainsString('overflow: visible;', $aMatches[1]);

        $sPreview = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/_tools/theme-preview.html');
        self::assertIsString($sPreview);
        self::assertStringContainsString('dropdown-submenu open', $sPreview);
    }

    public function testOnlyTopLevelNavigationUsesBootstrapDropdowns(): void
    {
        $sScript = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/static/js/common.js');
        self::assertIsString($sScript);
        self::assertStringContainsString("$('.navbar').on('click', '.dropdown-submenu > .dropdown-toggle'", $sScript);
        self::assertStringContainsString('oEvent.stopPropagation();', $sScript);
        self::assertStringContainsString(".children('.dropdown-toggle').attr('aria-expanded', 'false')", $sScript);
        self::assertStringContainsString("$(this).attr('aria-expanded', 'true')", $sScript);

        foreach (['base', 'premium'] as $sTheme) {
            $sTemplate = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/templates/themes/' . $sTheme . '/tpl/top_menu.inc.tpl');
            self::assertIsString($sTemplate);
            self::assertStringContainsString('data-bs-toggle="collapse" data-bs-target="#navbar"', $sTemplate);
            self::assertStringContainsString('data-bs-toggle="dropdown"', $sTemplate);
            self::assertStringNotContainsString('data-toggle=', $sTemplate);
            self::assertStringContainsString(
                'title="{lang \'Admin Blog\'}" class="dropdown-toggle" role="button" aria-expanded="false" data-submenu',
                $sTemplate
            );
        }
    }

    public function testEveryThemeProvidesSharedLayoutAssets(): void
    {
        $sThemesDirectory = dirname(PH7_PATH_PROTECTED) . '/templates/themes';
        $aThemeDirectories = glob($sThemesDirectory . '/*', GLOB_ONLYDIR);

        $this->assertIsArray($aThemeDirectories);
        $this->assertNotEmpty($aThemeDirectories);

        foreach ($aThemeDirectories as $sThemeDirectory) {
            foreach (self::SHARED_LAYOUT_ASSETS as $sAsset) {
                $this->assertFileExists(
                    $sThemeDirectory . '/css/' . $sAsset,
                    sprintf('%s must provide css/%s for the shared layout', basename($sThemeDirectory), $sAsset)
                );
            }
        }
    }

    public function testPluginSurfacesUseThemeAwareTextAndBackgrounds(): void
    {
        $sCss = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/templates/themes/base/css/design_system.css');
        self::assertIsString($sCss);

        foreach (['div.apprise .apprise-buttons button', '#tiptip_content'] as $sSelector) {
            self::assertSame(1, preg_match('/^' . preg_quote($sSelector, '/') . '\\s*\\{([^}]+)\\}/m', $sCss, $aMatches));
            self::assertStringContainsString('background: var(--ph7-', $aMatches[1]);
            self::assertStringContainsString('color: var(--ph7-', $aMatches[1]);
            self::assertStringContainsString('text-shadow: none;', $aMatches[1]);
        }
    }

    public function testEveryLocalCssImportResolves(): void
    {
        $sThemesDirectory = dirname(PH7_PATH_PROTECTED) . '/templates/themes';
        $aThemeDirectories = glob($sThemesDirectory . '/*', GLOB_ONLYDIR);

        foreach ($aThemeDirectories as $sThemeDirectory) {
            $aCssFiles = $this->findFiles($sThemeDirectory . '/css', '.css');

            foreach ($aCssFiles as $sCssFile) {
                $sCss = file_get_contents($sCssFile);
                preg_match_all('/@import\s+url\(([^)]+)\)/i', $sCss, $aImports);

                foreach ($aImports[1] as $sImport) {
                    $sImport = trim($sImport, " \t\n\r\0\x0B\"'");
                    $sImportPath = str_replace(
                        [
                            '[$url_def_tpl_css]',
                            '[$url_theme][$current_tpl_name]/css/'
                        ],
                        [
                            $sThemesDirectory . '/base/css/',
                            $sThemeDirectory . '/css/'
                        ],
                        $sImport
                    );

                    $this->assertFileExists(
                        $sImportPath,
                        sprintf('%s imports the missing file %s', $sCssFile, $sImport)
                    );
                }
            }
        }
    }

    public function testTemplatesRetainAccessibleBrowserAndSignupNavigation(): void
    {
        $sProjectRoot = dirname(PH7_PATH_PROTECTED);
        $aTemplateFiles = array_merge(
            $this->findFiles($sProjectRoot . '/templates', '.tpl'),
            $this->findFiles($sProjectRoot . '/_protected/app/system/modules', '.tpl')
        );

        foreach ($aTemplateFiles as $sTemplateFile) {
            $sTemplate = file_get_contents($sTemplateFile);

            $this->assertIsString($sTemplate);
            $this->assertDoesNotMatchRegularExpression(
                '/(?:maximum-scale\s*=\s*1|user-scalable\s*=\s*no)/i',
                $sTemplate,
                sprintf('%s must allow users to zoom', $sTemplateFile)
            );
        }

        $aTopMenuTemplates = [
            $sProjectRoot . '/templates/themes/base/tpl/top_menu.inc.tpl',
            $sProjectRoot . '/templates/themes/premium/tpl/top_menu.inc.tpl'
        ];

        foreach ($aTopMenuTemplates as $sTopMenuTemplate) {
            $sTemplate = file_get_contents($sTopMenuTemplate);

            $this->assertIsString($sTemplate);
            $this->assertStringContainsString(
                '$design->url(\'user\', \'signup\', \'step1\')',
                $sTemplate
            );
            $this->assertStringContainsString(
                '$sNearbyCountry !== \'\' ? Framework\\Mvc\\Router\\Uri::get(\'map\', \'country\', \'index\'',
                $sTemplate
            );
            $this->assertStringContainsString(
                ': Framework\\Mvc\\Router\\Uri::get(\'user\', \'browse\', \'index\')',
                $sTemplate
            );
            $this->assertStringContainsString(
                '$str->escapeAttribute($sNearbyUrl)',
                $sTemplate
            );
            $this->assertStringNotContainsString('$sNearbyUrl = $design->url(', $sTemplate);
            $this->assertStringNotContainsString('href="{% $sNearbyUrl %}"', $sTemplate);
            $this->assertStringNotContainsString(
                'Geo::getCountry() . PH7_SH. Framework\\Geo\\Ip\\Geo::getCity()',
                $sTemplate
            );
        }

        $sSitemapLinksTemplate = file_get_contents(
            $sProjectRoot . '/_protected/app/system/modules/xml/views/base/tpl/links.xml.tpl'
        );

        $this->assertIsString($sSitemapLinksTemplate);
        $this->assertStringContainsString(
            '$sNearbyCountry !== \'\' ? Framework\\Mvc\\Router\\Uri::get(\'map\', \'country\', \'index\'',
            $sSitemapLinksTemplate
        );
        $this->assertStringContainsString(
            ': Framework\\Mvc\\Router\\Uri::get(\'user\', \'browse\', \'index\')',
            $sSitemapLinksTemplate
        );
        $this->assertStringContainsString(
            '$str->escapeAttribute($sNearbyUrl)',
            $sSitemapLinksTemplate
        );
        $this->assertStringNotContainsString('$sNearbyUrl = $design->url(', $sSitemapLinksTemplate);
        $this->assertStringNotContainsString(
            'url="{% $sNearbyUrl %}"',
            $sSitemapLinksTemplate
        );
        $this->assertStringNotContainsString(
            'Geo::getCountry() . PH7_SH. Framework\\Geo\\Ip\\Geo::getCity()',
            $sSitemapLinksTemplate
        );

        $oRoutes = new DOMDocument;
        $this->assertTrue($oRoutes->load($sProjectRoot . '/_protected/app/configs/routes/en.xml'));

        foreach ($oRoutes->getElementsByTagName('route') as $oRoute) {
            if (!preg_match(
                '`^' . $oRoute->getAttribute('url') . FrontController::REGEX_URL_EXTRA_OPTIONS . '$`',
                'signup'
            )) {
                continue;
            }

            $this->assertSame('user', $oRoute->getAttribute('module'));
            $this->assertSame('signup', $oRoute->getAttribute('controller'));
            $this->assertSame('step1', $oRoute->getAttribute('action'));

            return;
        }

        $this->fail('The public signup URL does not match a configured route.');
    }

    public function testCookieBarDependencyIsPinnedAndIntegrityChecked(): void
    {
        $sProjectRoot = dirname(PH7_PATH_PROTECTED);
        $aLayoutFiles = [
            $sProjectRoot . '/templates/themes/base/tpl/layout.tpl',
            $sProjectRoot . '/templates/themes/premium/tpl/layout.tpl'
        ];

        foreach ($aLayoutFiles as $sLayoutFile) {
            $sLayout = file_get_contents($sLayoutFile);

            $this->assertIsString($sLayout);
            $this->assertStringContainsString('cookie-bar@1.10.3/', $sLayout);
            $this->assertStringContainsString('integrity="sha384-', $sLayout);
            $this->assertStringNotContainsString('cookie-bar/cookiebar-latest', $sLayout);
        }
    }

    public function testRegistrationHistoryRendersWithoutSendingTotalsToAChartProvider(): void
    {
        $sAdminTemplateDirectory = dirname(PH7_PATH_PROTECTED) .
            '/_protected/app/system/modules/admin123/views/base/tpl';
        $sTemplate = file_get_contents($sAdminTemplateDirectory . '/main/stat.tpl');
        self::assertIsString($sTemplate);
        self::assertStringContainsString('$daily_registrations', $sTemplate);
        self::assertStringContainsString('<meter ', $sTemplate);
        self::assertStringNotContainsString('<script', $sTemplate);
    }

    public function testAdminChartsUseCurrentLoaderApi(): void
    {
        $sAdminTemplateDirectory = dirname(PH7_PATH_PROTECTED) .
            '/_protected/app/system/modules/admin123/views/base/tpl';
        $aChartTemplates = [
            $sAdminTemplateDirectory . '/tool/cache.tpl',
            $sAdminTemplateDirectory . '/tool/freespace.tpl'
        ];

        foreach ($aChartTemplates as $sChartTemplate) {
            $sTemplate = file_get_contents($sChartTemplate);

            $this->assertIsString($sTemplate);
            $this->assertStringContainsString('https://www.gstatic.com/charts/loader.js', $sTemplate);
            $this->assertStringContainsString('google.charts.load(', $sTemplate);
            $this->assertStringNotContainsString('https://www.google.com/jsapi', $sTemplate);
            $this->assertStringNotContainsString('google.load(', $sTemplate);
        }
    }

    public function testAdminChartsRedrawAfterViewportChanges(): void
    {
        $sAdminTemplateDirectory = dirname(PH7_PATH_PROTECTED) .
            '/_protected/app/system/modules/admin123/views/base/tpl';
        $aChartResizeBindings = [
            $sAdminTemplateDirectory . '/tool/cache.tpl' => 'resize.ph7CacheChart',
            $sAdminTemplateDirectory . '/tool/freespace.tpl' => 'resize.ph7FreeSpaceChart'
        ];

        foreach ($aChartResizeBindings as $sChartTemplate => $sResizeEvent) {
            $sTemplate = file_get_contents($sChartTemplate);

            $this->assertIsString($sTemplate);
            $this->assertStringContainsString("off('{$sResizeEvent}')", $sTemplate);
            $this->assertStringContainsString("on('{$sResizeEvent}'", $sTemplate);
            $this->assertStringContainsString('clearTimeout(', $sTemplate);
            $this->assertStringContainsString('setTimeout(', $sTemplate);
        }
    }

    public function testAdminDashboardKeepsProjectNewsConcise(): void
    {
        $sTemplate = file_get_contents(
            dirname(PH7_PATH_PROTECTED) .
            '/_protected/app/system/modules/admin123/views/base/tpl/main/news.inc.tpl'
        );

        $this->assertIsString($sTemplate);
        $this->assertStringContainsString('XmlDesignCore::softwareNews(3)', $sTemplate);
        $this->assertStringNotContainsString('XmlDesignCore::softwareNews(10)', $sTemplate);
    }

    public function testThemeFormControlsRetainResponsiveBorderBoxSizing(): void
    {
        $sProjectRoot = dirname(PH7_PATH_PROTECTED);
        $aFormStylesheets = [
            $sProjectRoot . '/templates/themes/base/css/form.css',
            $sProjectRoot . '/templates/themes/premium/css/form.css'
        ];

        foreach ($aFormStylesheets as $sFormStylesheet) {
            $sCss = file_get_contents($sFormStylesheet);

            $this->assertIsString($sCss);
            $this->assertStringContainsString('box-sizing: border-box;', $sCss);
            $this->assertStringNotContainsString('box-sizing: content-box;', $sCss);
        }
    }

    public function testThemeContentRowsMatchTheCustomContainerGutter(): void
    {
        $sProjectRoot = dirname(PH7_PATH_PROTECTED);
        $aCommonStylesheets = [
            $sProjectRoot . '/templates/themes/base/css/common.css',
            $sProjectRoot . '/templates/themes/premium/css/common.css'
        ];

        foreach ($aCommonStylesheets as $sCommonStylesheet) {
            $sCss = file_get_contents($sCommonStylesheet);

            $this->assertIsString($sCss);
            $this->assertMatchesRegularExpression(
                '/#content\s*>\s*\.row\s*\{[^}]*margin-left:\s*-12px;[^}]*margin-right:\s*-12px;/s',
                $sCss
            );
        }
    }

    public function testVideoSplashKeepsItsBackgroundVisible(): void
    {
        $sCss = file_get_contents(
            dirname(PH7_PATH_PROTECTED) . '/templates/themes/base/css/video_splash.css'
        );

        $this->assertIsString($sCss);
        $this->assertMatchesRegularExpression(
            '/html, body\s*\{[^}]*background:\s*transparent;/s',
            $sCss
        );
        $this->assertStringContainsString(
            '#form_login_user label, #form_join_user label',
            $sCss
        );
        $this->assertStringContainsString('color: #333 !important;', $sCss);
    }

    private function findFiles(string $sDirectory, string $sSuffix): array
    {
        $aFiles = [];
        $oIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sDirectory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($oIterator as $oFile) {
            if ($oFile->isFile() && str_ends_with($oFile->getFilename(), $sSuffix)) {
                $aFiles[] = $oFile->getPathname();
            }
        }

        sort($aFiles);

        return $aFiles;
    }
}
