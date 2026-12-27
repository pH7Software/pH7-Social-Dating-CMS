<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7cms.com>
 * @copyright        (c) 2017-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Framework / Layout / Html
 */

namespace PH7\Test\Unit\Framework\Layout\Html;

@session_start();

use ErrorException;
use PH7\Framework\Config\Config;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Session\Session;
use PHPUnit\Framework\TestCase;

class DesignTest extends TestCase
{
    private Design $oDesign;

    private Session $oSession;

    private Config $oConfig;

    protected function setUp(): void
    {
        if (!defined('PH7_STATIC')) {
            define('PH7_STATIC', 'static/');
        }

        $this->oConfig = Config::getInstance();
        $this->oSession = new Session;
        $this->oDesign = new Design;
    }

    public function testAvatarLookupsShareOnePageBudget(): void
    {
        $oElapsed = new \ReflectionProperty(Design::class, 'iGravatarTimeNs');
        $oRemaining = new \ReflectionMethod(Design::class, 'remainingGravatarMs');
        $iPrevious = $oElapsed->getValue();
        try {
            $oElapsed->setValue(null, 240_000_000);
            self::assertSame(10, $oRemaining->invoke(null));
            $oElapsed->setValue(null, 249_500_000);
            self::assertSame(0, $oRemaining->invoke(null));
            $oElapsed->setValue(null, 251_000_000);
            self::assertSame(0, $oRemaining->invoke(null));
        } finally {
            $oElapsed->setValue(null, $iPrevious);
        }
    }

    public function testSetFlashMsgWithDefaultType(): void
    {
        $this->oDesign->setFlashMsg('Hey You!');
        $this->assertSame('Hey You!', $this->oSession->get('flash_msg'));
        $this->assertSame('success', $this->oSession->get('flash_type'));
    }

    public function testSetFlashMsgWithErrorType(): void
    {
        $this->oDesign->setFlashMsg('Wrong Message!', Design::ERROR_TYPE);
        $this->assertSame('Wrong Message!', $this->oSession->get('flash_msg'));
        $this->assertSame('danger', $this->oSession->get('flash_type'));
    }

    public function testSetFlashMsgWithWrongType(): void
    {
        $this->oDesign->setFlashMsg('blabla', 'wrong_type');
        $this->assertSame('blabla', $this->oSession->get('flash_msg'));
        $this->assertSame('success', $this->oSession->get('flash_type'));
    }

    /**
     * A member without a country, or an IP that Geo can't locate, gives no country code.
     * That must show the neutral flag without passing NULL on to string functions (PHP 9 rejects it).
     */
    public function testSmallFlagIconForUnknownCountryIsTheNeutralFlag(): void
    {
        set_error_handler(static function (int $iSeverity, string $sMessage): bool {
            throw new ErrorException($sMessage, 0, $iSeverity);
        });

        try {
            foreach ([null, ''] as $mCountryCode) {
                ob_start();
                try {
                    $this->oDesign->getSmallFlagIcon($mCountryCode);
                } finally {
                    $sOutput = ob_get_clean();
                }

                $this->assertSame(PH7_IMG . 'flag/s/' . Design::NONE_FLAG_FILENAME, $sOutput);
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testMessageIsEncodedForJavaScript(): void
    {
        $sPayload = '");alert(document.domain);//</script><img src=x onerror=alert(1)>';
        $this->oDesign->setMessage($sPayload);

        ob_start();
        try {
            $this->oDesign->message();
            $sOutput = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertIsString($sOutput);
        $this->assertStringContainsString('Apprise("', $sOutput);
        $this->assertStringContainsString('\\u0026#34;);alert', $sOutput);
        $this->assertStringNotContainsString('onerror', $sOutput);
        $this->assertStringNotContainsString('</script><img', $sOutput);
        $this->assertStringNotContainsString($sPayload, $sOutput);
    }

    public function testErrorIsEncodedForJavaScript(): void
    {
        $sPayload = '");alert(document.domain);//</script><img src=x onerror=alert(1)>';
        $this->oDesign->setError($sPayload);

        ob_start();
        try {
            $this->oDesign->error();
            $sOutput = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertIsString($sOutput);
        $this->assertStringContainsString('Apprise("', $sOutput);
        $this->assertStringContainsString('\\u0026#34;);alert', $sOutput);
        $this->assertStringNotContainsString('onerror', $sOutput);
        $this->assertStringNotContainsString('</script><img', $sOutput);
        $this->assertStringNotContainsString($sPayload, $sOutput);
    }

    public function testPopupConfirmationEncodesLabelAndClass(): void
    {
        $sPayload = '<img src=x onerror=alert(1)>';

        ob_start();
        $this->oDesign->popupLinkConfirm(
            $sPayload,
            'user',
            'main',
            'delete',
            '1',
            'button" onmouseover="alert(1)'
        );
        $sOutput = ob_get_clean();

        $this->assertIsString($sOutput);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $sOutput);
        $this->assertStringContainsString('class="button&quot; onmouseover=&quot;alert(1)"', $sOutput);
        $this->assertStringNotContainsString('<img src=x', $sOutput);
        $this->assertStringNotContainsString('class="button" onmouseover="', $sOutput);
    }

    public function testHtmlTagEncodesAttributesAndText(): void
    {
        $this->expectOutputString('<a title="A &quot;quoted&quot; title">&lt;b&gt;Name&lt;/b&gt;</a>');

        $this->oDesign->htmlTag('a', ['title' => 'A "quoted" title'], true, '<b>Name</b>');
    }

    public function testInvalidProfileLinksRenderAsTextWithoutIcons(): void
    {
        foreach (['ftp://example.com', 'https://example.com/?x=" extra="value', 'Main Street http'] as $sLink) {
            ob_start();
            try {
                $this->oDesign->favicon($sLink);
                $this->oDesign->urlTag($sLink);
                $sOutput = ob_get_contents();
            } finally {
                ob_end_clean();
            }

            $this->assertSame(htmlspecialchars($sLink, ENT_QUOTES, 'utf-8'), $sOutput);
        }
    }

    public function testFaviconShowsTheHostOfAValidWebLink(): void
    {
        $this->expectOutputRegex('~<img [^>]*alt="example.com"[^>]*>~');

        $this->oDesign->favicon('https://example.com/about');
    }

    public function testUrlTagPreservesQueryParametersAndLinkProtection(): void
    {
        ob_start();
        try {
            $this->oDesign->urlTag('https://example.com/?a=1&b=2');
            $sOutput = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertIsString($sOutput);
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $sOutput);
        $this->assertStringContainsString('rel="nofollow noopener noreferrer"', $sOutput);
    }
}
