<?php

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\AnalyticsConsentCore;
use PH7\Framework\Cookie\Cookie;
use PHPUnit\Framework\TestCase;

final class AnalyticsConsentTest extends TestCase
{
    public function testApprovalOnlyAppliesToTheConfiguredSnippetOnThisSite(): void
    {
        $oCookie = $this->createStub(Cookie::class);
        $oCookie->method('get')->willReturn(hash('sha256', PH7_URL_ROOT . "\n" . 'original'));

        self::assertSame('original', (new AnalyticsConsentCore('original', $oCookie))->allowedCode());
        foreach (['', '  ', 'changed'] as $sCode) {
            $oConsent = new AnalyticsConsentCore($sCode, $oCookie);
            self::assertSame('', $oConsent->allowedCode());
            self::assertFalse($oConsent->hasChoice());
        }
    }

    public function testRejectionSurvivesChangesWithoutPromptingAgain(): void
    {
        $oCookie = $this->createStub(Cookie::class);
        $oCookie->method('get')->willReturn('declined');

        $oConsent = new AnalyticsConsentCore('updated', $oCookie);
        self::assertTrue($oConsent->hasChoice());
        self::assertSame('', $oConsent->allowedCode());
    }

    public function testMissingOrMalformedPreferencesLeaveAnalyticsOff(): void
    {
        foreach (['', 'allow', ['allow'], null] as $mValue) {
            $oCookie = $this->createStub(Cookie::class);
            $oCookie->method('get')->willReturn($mValue);
            $oConsent = new AnalyticsConsentCore('configured', $oCookie);
            self::assertFalse($oConsent->hasChoice());
            self::assertSame('', $oConsent->allowedCode());
        }
    }
}
