<?php
/**
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package PH7 / Test / Unit / Framework / Security / Validate
 */

namespace PH7\Test\Unit\Framework\Security\Validate;

use PH7\Framework\Security\Validate\Filter;
use PH7\Framework\Security\Validate\Purifier;
use PHPUnit\Framework\TestCase;

final class PurifierTest extends TestCase
{
    private Purifier $oPurifier;

    protected function setUp(): void
    {
        $this->oPurifier = new Purifier;
    }

    public function testReportedPayloadIsRemovedThroughLegacyFilterApi(): void
    {
        $sPayload = '<svg onload=window.__xss=String.fromCharCode(80,87,78,69,68)>';
        if (!defined('PH7_DOMAIN_COOKIE')) {
            define('PH7_DOMAIN_COOKIE', 'localhost');
        }

        $this->assertSame('', (new Filter)->xssClean($sPayload));
    }

    public function testPreservesSafeRichTextWithoutEventHandlers(): void
    {
        $sHtml = '<p><strong>Hello</strong> <a href="https://example.com" onclick="bad()">link</a></p>';

        $this->assertSame(
            '<p><strong>Hello</strong> <a href="https://example.com">link</a></p>',
            $this->oPurifier->xssClean($sHtml)
        );
    }

    public function testRejectsJavascriptUrls(): void
    {
        $this->assertSame(
            '<a>unsafe</a>',
            $this->oPurifier->xssClean('<a href="javascript:alert(1)">unsafe</a>')
        );
    }

    public function testRemovesInlineStylesAfterLegacyEditorRetirement(): void
    {
        $this->assertSame(
            '<p>Text</p>',
            $this->oPurifier->xssClean('<p style="color:red;position:absolute">Text</p>')
        );
    }

    public function testLongArticleKeepsItsLastParagraphAndInternalLinks(): void
    {
        $sHtml = '<p>' . str_repeat('Café ', 5000) . 'end</p><a href="/events">Events</a>';

        self::assertSame($sHtml, $this->oPurifier->xssClean($sHtml));
    }

    public function testEditingAnExistingPostKeepsLinkDestinationsAndLocalPhotos(): void
    {
        $sPost = '<p><a href="/events/4?day=1&amp;hour=2">Meet</a> <a href="mailto:meet@example.org">RSVP</a>'
            . '<img src="/media/cover.jpg" alt="Our walk" /></p>';
        $sEdited = $this->oPurifier->xssClean($sPost);

        // Editors can re-encode attribute values without changing their meaning.
        $oDocument = new \DOMDocument();
        $oDocument->loadHTML($sEdited);
        $oLinks = $oDocument->getElementsByTagName('a');

        self::assertSame('/events/4?day=1&hour=2', $oLinks->item(0)?->getAttribute('href'));
        self::assertSame('mailto:meet@example.org', $oLinks->item(1)?->getAttribute('href'));
        self::assertSame('/media/cover.jpg', $oDocument->getElementsByTagName('img')->item(0)?->getAttribute('src'));
        self::assertSame($sEdited, $this->oPurifier->xssClean($sEdited));
    }

    public function testRetainsMemberFormattingWithoutIdsOrEmbeddedFrames(): void
    {
        self::assertSame(
            '<p><strong>Walk</strong></p>',
            $this->oPurifier->xssClean('<p id="event"><strong>Walk</strong></p><iframe src="/event"></iframe>')
        );
    }

    public function testOversizedArticleIsRejectedInsteadOfSavingAPartialEdit(): void
    {
        $this->expectException(\LengthException::class);

        $this->oPurifier->xssClean(str_repeat('a', 1_048_576) . 'b');
    }

    public function testCleansNestedArrays(): void
    {
        $this->assertSame(
            ['safe' => '<em>Text</em>', 'nested' => ['unsafe' => '']],
            $this->oPurifier->xssClean([
                'safe' => '<em>Text</em>',
                'nested' => ['unsafe' => '<svg onload=alert(1)>']
            ])
        );
    }
}
