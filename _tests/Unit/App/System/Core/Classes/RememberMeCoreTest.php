<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Classes;

use PH7\RememberMeCore;
use PHPUnit\Framework\TestCase;

final class RememberMeCoreTest extends TestCase
{
    private string $sDirectory;

    protected function setUp(): void
    {
        $this->sDirectory = sys_get_temp_dir() . '/ph7-session-' . bin2hex(random_bytes(8)) . '/';
        mkdir($this->sDirectory, 0700);
    }

    protected function tearDown(): void
    {
        if (is_file($this->sDirectory . '.remember-me.key')) {
            unlink($this->sDirectory . '.remember-me.key');
        }
        rmdir($this->sDirectory);
        (new RememberMeCore())->setRememberDuration(RememberMeCore::DEFAULT_COOKIE_DURATION);
    }

    public function testOnlyTheOriginalMemberCanResumeUntilCredentialsChange(): void
    {
        $oUser = (object)['profileId' => 17, 'password' => 'test-password-hash'];
        $oRemember = new RememberMeCore($this->sDirectory);
        $sToken = $oRemember->issueToken($oUser);
        self::assertNotNull($sToken);
        self::assertNotSame($sToken, $oRemember->issueToken($oUser));
        self::assertTrue((new RememberMeCore($this->sDirectory))->isTokenValid($oUser, $sToken));
        self::assertFalse($oRemember->isTokenValid($oUser, str_repeat('a', 40)));
        $oUser->profileId = 18;
        self::assertFalse($oRemember->isTokenValid($oUser, $sToken));
        $oUser->profileId = 17;
        $oUser->isTwoFactorAuth = 1;
        self::assertFalse($oRemember->isTokenValid($oUser, $sToken));
        $oUser->isTwoFactorAuth = 0;
        $oUser->password = 'new-test-password-hash';
        self::assertFalse($oRemember->isTokenValid($oUser, $sToken));
    }

    public function testExpiryAndKeyRotationInvalidateCookies(): void
    {
        $oUser = (object)['profileId' => 42, 'password' => 'test-password-hash'];
        $oRemember = new RememberMeCore($this->sDirectory);
        $sToken = $oRemember->issueToken($oUser);
        self::assertNotNull($sToken);
        unlink($this->sDirectory . '.remember-me.key');
        self::assertFalse($oRemember->isTokenValid($oUser, $sToken));
        $oRemember->setRememberDuration(-1);
        $sExpired = $oRemember->issueToken($oUser);
        self::assertNotNull($sExpired);
        self::assertFalse($oRemember->isTokenValid($oUser, $sExpired));
        self::assertFalse($oRemember->isTokenValid($oUser, $sToken));
    }
}
