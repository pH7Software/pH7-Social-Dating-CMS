<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Api\Controller;

use PH7\Framework\Config\Config;
use PH7\Framework\Http\Rest\Rest;
use PH7\Framework\Session\Session;
use PH7\UserController;
use PH7\UserCore;
use PH7\UserCoreModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserLoginTest extends TestCase
{
    public static function accountCases(): array
    {
        return [
            'eligible member' => [true, '0', true, true],
            'unverified account' => [true, '0', 'Pending activation', false],
            'banned account' => [true, '0', 'Banned', false],
            'second factor required' => [true, '1', true, false],
            'missing second factor status' => [true, null, true, false],
            'missing profile' => [false, '0', true, false],
            'incorrect credentials' => [true, '0', true, false, false],
            'different member' => [true, '0', true, false, true, 'other@example.com']
        ];
    }

    #[DataProvider('accountCases')]
    public function testOnlyEligibleMembersReceiveASession(
        bool $bHasProfile,
        ?string $sTwoFactor,
        bool|string $mStatus,
        bool $bAllowed,
        bool $bValidLogin = true,
        string $sEmail = 'member@example.com'
    ): void {
        require_once PH7_PATH_SYS_MOD . 'api/controllers/MainController.php';
        require_once PH7_PATH_SYS_MOD . 'api/controllers/UserController.php';
        $oProfile = $bHasProfile ? (object)[
            'email' => $sEmail,
            'profileId' => 42,
            'isTwoFactorAuth' => $sTwoFactor
        ] : false;
        $oRest = $this->createMock(Rest::class);
        $oRest->method('getRequestMethod')->willReturn('POST');
        $oRest->method('getBody')->willReturn(json_encode([
            'email' => 'Member@example.com',
            'password' => 'test-password',
            'extra' => 'unrelated field'
        ], JSON_THROW_ON_ERROR));
        $oRest->expects(self::once())->method('response')->willReturnCallback(
            static function (string $sBody, int $iCode = 200) use ($bAllowed): void {
                $aResult = json_decode($sBody, true, 512, JSON_THROW_ON_ERROR);
                if ($bAllowed) {
                    self::assertSame(200, $iCode);
                    self::assertSame(['status' => 'success', 'profile_id' => 42, 'email' => 'member@example.com'], $aResult);
                } else {
                    self::assertSame(400, $iCode);
                    self::assertSame('failed', $aResult['status']);
                    self::assertArrayNotHasKey('profile_id', $aResult);
                    self::assertArrayNotHasKey('email', $aResult);
                }
            }
        );

        $oModel = $this->createMock(UserCoreModel::class);
        $oModel->method('login')->willReturn($bValidLogin);
        $oModel->method('getId')->willReturn(42);
        $oModel->expects(self::never())->method('readProfile');
        $oModel->expects($bValidLogin ? self::once() : self::never())->method('readCurrentProfile')->with(42)->willReturn($oProfile);
        $oUser = $this->createMock(UserCore::class);
        $oUser->method('checkAccountStatus')->willReturn($mStatus);
        $oUser->expects($bAllowed ? self::once() : self::never())->method('setAuth')->with($oProfile, $oModel);

        $oController = new class($oRest, $oModel, $oUser, $this->createStub(Session::class)) extends UserController {
            public function __construct(Rest $oRest, UserCoreModel $oModel, UserCore $oUser, Session $oSession)
            {
                $this->oRest = $oRest;
                $this->oUserModel = $oModel;
                $this->oUser = $oUser;
                $this->session = $oSession;
            }
        };
        $oConfig = Config::getInstance();
        $aPreviousConfig = $oConfig->values;
        $aPreviousServer = $_SERVER;
        try {
            $oConfig->values['language.application']['timezone'] = 'UTC';
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $oController->login();
        } finally {
            $oConfig->values = $aPreviousConfig;
            $_SERVER = $aPreviousServer;
        }
    }
}
