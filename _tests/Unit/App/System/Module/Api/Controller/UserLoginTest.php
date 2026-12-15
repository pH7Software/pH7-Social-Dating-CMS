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
use PHPUnit\Framework\TestCase;

final class UserLoginTest extends TestCase
{
    public function testLoginReturnsOnlyTheAuthenticatedMemberIdentity(): void
    {
        require_once PH7_PATH_SYS_MOD . 'api/controllers/MainController.php';
        require_once PH7_PATH_SYS_MOD . 'api/controllers/UserController.php';
        $oProfile = (object)['email' => 'member@example.com', 'profileId' => 42];
        $oRest = $this->createMock(Rest::class);
        $oRest->method('getRequestMethod')->willReturn('POST');
        $oRest->method('getBody')->willReturn(json_encode([
            'email' => 'Member@example.com',
            'password' => 'test-password',
            'extra' => 'unrelated field'
        ], JSON_THROW_ON_ERROR));
        $oRest->expects(self::once())->method('response')->with(self::callback(
            static fn (string $sBody): bool => json_decode($sBody, true, 512, JSON_THROW_ON_ERROR) === [
                'status' => 'success',
                'profile_id' => 42,
                'email' => 'member@example.com'
            ]
        ));

        $oModel = $this->createStub(UserCoreModel::class);
        $oModel->method('login')->willReturn(true);
        $oModel->method('getId')->willReturn(42);
        $oModel->method('readProfile')->willReturn($oProfile);
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('setAuth')->with($oProfile, $oModel);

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
