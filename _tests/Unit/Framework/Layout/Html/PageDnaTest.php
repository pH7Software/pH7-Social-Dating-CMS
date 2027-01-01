<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Framework / Layout / Html
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Framework\Layout\Html;

use PH7\Framework\Layout\Html\PageDna;
use PHPUnit\Framework\TestCase;

final class PageDnaTest extends TestCase
{
    public function testLayoutsIdentifyTheGeneratorIndependentlyOfFooterAndSiteSettings(): void
    {
        $sMeta = '<meta name="generator" content="pH7Builder (https://ph7builder.com/)" />';
        foreach (['base', 'premium'] as $sTheme) {
            $sLayout = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/templates/themes/' . $sTheme . '/tpl/layout.tpl');
            self::assertIsString($sLayout);
            $sHtml = PageDna::withGenerator($sLayout);
            // All PH7Tpl expressions, including the dynamic charset, must survive intact.
            self::assertSame($sLayout, str_replace('  ' . $sMeta . "\n  ", '', $sHtml));
            self::assertSame(1, substr_count($sHtml, 'name="generator"'));
            self::assertStringContainsString($sMeta, explode('</head>', $sHtml, 2)[0]);
            self::assertSame($sHtml, PageDna::withGenerator($sHtml));
        }

        $sCustom = '<html><HEAD lang="en"><title>My club</title></HEAD><body></body></html>';
        self::assertStringContainsString($sMeta, PageDna::withGenerator($sCustom));
        $sLegacy = '<meta name="generator" content="{software_name}, v{software_version}" />';
        foreach ([$sLegacy, '<!-- ' . $sLegacy . ' -->'] as $sTag) {
            $sHtml = PageDna::withGenerator('<head>' . $sTag . '</head>');
            self::assertSame(1, substr_count($sHtml, 'name="generator"'));
            self::assertStringContainsString($sMeta . "\n  </head>", $sHtml);
            self::assertStringNotContainsString('{software_version}', $sHtml);
        }
        self::assertSame('<header>Members</header>', PageDna::withGenerator('<header>Members</header>'));
    }

    public function testCommentUsesConciseProjectAttribution(): void
    {
        $sComment = PageDna::generateHtmlComment();

        $this->assertStringContainsString('pH7Builder', $sComment);
        $this->assertStringContainsString('Pierre-Henry Soria', $sComment);
        $this->assertStringContainsString('github.com/pH7Software', $sComment);
        $this->assertStringNotContainsString('cannot be removed', $sComment);
        $this->assertStringNotContainsString('pH7CMS', $sComment);
    }

    public function testLegacyConstantNamesRemainCompatible(): void
    {
        $this->assertSame(PageDna::COMMENT_PH7BUILDER, PageDna::COMMENT_PH7CMS);
        $this->assertSame(PageDna::COMMENT_PH7BUILDER, PageDna::COMMENT_BUILT_WITH_PH7CMS);
    }
}
