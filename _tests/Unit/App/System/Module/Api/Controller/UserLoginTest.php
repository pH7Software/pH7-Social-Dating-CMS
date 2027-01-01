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
use PH7\Framework\Mvc\Model\Security as SecurityModel;
use PH7\Framework\Security\Security;
use PH7\Framework\Session\Session;
use PH7\JustHttp\StatusCode;
use PH7\CredentialStatusCore;
use PH7\RegistrationCore;
use PH7\SmsVerificationCore;
use PH7\TwoFactorAuthCore;
use PH7\UserController;
use PH7\UserCore;
use PH7\UserCoreModel;
use PHPUnit\Framework\TestCase;

final class UserLoginTest extends TestCase
{
    public function testLoginAuthenticatesAnEligibleMember(): void
    {
        $oProfile = (object)['email' => 'member@example.com', 'profileId' => 42];
        $oAttemptState = (object)[];
        $oRest = $this->createRest($this->loginBody());
        $oRest->expects(self::once())->method('response')->with(
            self::callback(
                static fn (string $sBody): bool => json_decode($sBody, true, 512, JSON_THROW_ON_ERROR) === [
                    'status' => 'success',
                    'profile_id' => 42,
                    'email' => 'member@example.com'
                ]
            ),
            StatusCode::OK
        );

        $oModel = $this->createLoggedInModel($oProfile);
        $oSession = $this->createStub(Session::class);
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('checkAccountStatus')->with($oProfile)->willReturn(true);
        $oUser->expects(self::once())->method('setAuth')->with(
            $oProfile,
            $oModel,
            $oSession,
            self::isInstanceOf(SecurityModel::class)
        );

        $this->invokeLogin(
            $this->createController($oRest, $oModel, $oUser, $oSession, attemptState: $oAttemptState)
        );
        self::assertTrue($oAttemptState->allowedCheck);
        self::assertSame('member@example.com', $oAttemptState->checkedEmail);
        self::assertTrue($oAttemptState->cleared);
        self::assertFalse($oAttemptState->failureRecorded);
        self::assertTrue($oAttemptState->captchaFailuresCleared);
        self::assertTrue($oAttemptState->locationChecked);
    }

    public function testLoginRehashesAnOutdatedPasswordHash(): void
    {
        $oProfile = (object)[
            'email' => 'member@example.com',
            'profileId' => 42,
            'password' => password_hash('test-password', PASSWORD_BCRYPT, ['cost' => 4])
        ];
        $oRest = $this->createRest($this->loginBody());
        $oRest->expects(self::once())->method('response')->with(
            self::anything(),
            StatusCode::OK
        );
        $oModel = $this->createMock(UserCoreModel::class);
        $oModel->method('login')->willReturn(true);
        $oModel->method('getId')->willReturn(42);
        $oModel->method('readProfile')->willReturn($oProfile);
        $oModel->expects(self::once())->method('changePassword')->with(
            'member@example.com',
            'test-password',
            \PH7\DbTableName::MEMBER
        );
        $oSession = $this->createStub(Session::class);
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('checkAccountStatus')->with($oProfile)->willReturn(true);
        $oUser->expects(self::once())->method('setAuth');

        self::assertNotFalse(Security::pwdNeedsRehash('test-password', $oProfile->password));

        $this->invokeLogin(
            $this->createController($oRest, $oModel, $oUser, $oSession)
        );
    }

    public function testLoginStopsBeforeCheckingCredentialsWhenAttemptsAreBlocked(): void
    {
        $oRest = $this->createRest($this->loginBody());
        $oRest->expects(self::once())->method('response')->with(
            self::callback(
                static function (string $sBody): bool {
                    $aResponse = json_decode($sBody, true, 512, JSON_THROW_ON_ERROR);

                    return $aResponse['status'] === 'failed' && isset($aResponse['msg']);
                }
            ),
            StatusCode::FORBIDDEN
        );
        $oModel = $this->createMock(UserCoreModel::class);
        $oModel->expects(self::never())->method('login');
        $oAttemptState = (object)[];
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $oModel,
                $oUser,
                $this->createStub(Session::class),
                loginAttemptAllowed: false,
                attemptState: $oAttemptState
            )
        );
        self::assertTrue($oAttemptState->allowedCheck);
        self::assertFalse($oAttemptState->failureRecorded);
        self::assertFalse($oAttemptState->cleared);
    }

    public function testLoginRequiresCaptchaAfterRepeatedFailures(): void
    {
        $oRest = $this->createRest($this->loginBody());
        $oRest->expects(self::once())->method('response')->with(
            self::callback(
                static function (string $sBody): bool {
                    $aResponse = json_decode($sBody, true, 512, JSON_THROW_ON_ERROR);

                    return $aResponse['status'] === 'failed' &&
                        $aResponse['captcha_required'] === true &&
                        preg_match('/^' . preg_quote(PH7_URL_ROOT . 'asset/file/captcha/?r=', '/') . '[a-f0-9]{32}$/', $aResponse['captcha_url']) === 1;
                }
            ),
            StatusCode::FORBIDDEN
        );
        $oModel = $this->createMock(UserCoreModel::class);
        $oModel->expects(self::never())->method('login');
        $oAttemptState = (object)[];
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $oModel,
                $oUser,
                $this->createStub(Session::class),
                captchaRequired: true,
                captchaAnswerValid: false,
                attemptState: $oAttemptState
            )
        );
        self::assertTrue($oAttemptState->allowedCheck);
        self::assertTrue($oAttemptState->captchaValidated);
        self::assertFalse($oAttemptState->failureRecorded);
        self::assertFalse($oAttemptState->captchaFailuresCleared);
        self::assertFalse($oAttemptState->locationChecked);
    }

    public function testValidCaptchaAllowsLoginToContinue(): void
    {
        $oProfile = (object)['email' => 'member@example.com', 'profileId' => 42];
        $oRest = $this->createRest($this->loginBody('verified-captcha'));
        $oRest->expects(self::once())->method('response')->with(
            self::anything(),
            StatusCode::OK
        );
        $oAttemptState = (object)[];
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('checkAccountStatus')->with($oProfile)->willReturn(true);
        $oUser->expects(self::once())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $this->createLoggedInModel($oProfile),
                $oUser,
                $this->createStub(Session::class),
                captchaRequired: true,
                attemptState: $oAttemptState
            )
        );
        self::assertSame('verified-captcha', $oAttemptState->captchaAnswer);
        self::assertTrue($oAttemptState->captchaValidated);
        self::assertTrue($oAttemptState->captchaFailuresCleared);
    }

    public function testIncorrectPasswordRecordsAFailedLoginAttempt(): void
    {
        $oRest = $this->createRest($this->loginBody());
        $this->expectLoginFailure($oRest, 'Password or Email was incorrect.', StatusCode::BAD_REQUEST);
        $oAttemptState = (object)[];
        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $this->createLoggedInModel(
                    (object)['email' => 'member@example.com', 'profileId' => 42],
                    CredentialStatusCore::INCORRECT_PASSWORD_IN_DB
                ),
                $oUser,
                $this->createStub(Session::class),
                attemptState: $oAttemptState
            )
        );
        self::assertTrue($oAttemptState->failureRecorded);
        self::assertFalse($oAttemptState->cleared);
        self::assertTrue($oAttemptState->captchaFailureIncremented);
    }

    public function testLoginRejectsAccountsThatFailTheAccountStatusCheck(): void
    {
        $oProfile = (object)['email' => 'inactive@example.com', 'profileId' => 42];
        $oRest = $this->createRest($this->loginBody());
        $this->expectLoginFailure($oRest, 'Account is not eligible to sign in.', StatusCode::FORBIDDEN);

        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('checkAccountStatus')->with($oProfile)->willReturn('Activation required.');
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $this->createLoggedInModel($oProfile),
                $oUser,
                $this->createStub(Session::class),
                false,
                true,
                attemptState: (object)[]
            )
        );
    }

    public function testLoginStartsSmsChallengeWithoutAuthenticating(): void
    {
        $oProfile = (object)[
            'email' => 'pending@example.com',
            'profileId' => 42,
            'active' => RegistrationCore::SMS_ACTIVATION,
            'ban' => 0
        ];
        $oRest = $this->createRest($this->loginBody());
        $this->expectLoginFailure($oRest, 'SMS verification is required for this account.', StatusCode::FORBIDDEN);

        $oSession = $this->createMock(Session::class);
        $oSession->expects(self::once())->method('remove')->with(self::callback(
            static fn (array $aNames): bool => in_array(SmsVerificationCore::PROFILE_ID_SESS_NAME, $aNames, true)
        ));
        $oSession->expects(self::once())->method('regenerateId');
        $oSession->expects(self::once())->method('set')->with(self::callback(
            static fn (array $aChallenge): bool => $aChallenge[SmsVerificationCore::PROFILE_ID_SESS_NAME] === 42 &&
                isset($aChallenge['sms_verification_expires']) &&
                !isset($aChallenge['member_id'])
        ));

        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::never())->method('checkAccountStatus');
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $this->createLoggedInModel($oProfile),
                $oUser,
                $oSession,
                true
            )
        );
    }

    public function testLoginStartsTwoFactorChallengeWithoutAuthenticating(): void
    {
        $oProfile = (object)['email' => 'protected@example.com', 'profileId' => 42];
        $oRest = $this->createRest($this->loginBody());
        $this->expectLoginFailure($oRest, 'Two-factor authentication is required for this account.', StatusCode::FORBIDDEN);

        $oSession = $this->createMock(Session::class);
        $oSession->expects(self::once())->method('regenerateId');
        $oSession->expects(self::once())->method('set')->with(self::callback(
            static fn (array $aChallenge): bool => $aChallenge[TwoFactorAuthCore::PROFILE_ID_SESS_NAME] === 42 &&
                $aChallenge['2fa_module'] === 'user' &&
                isset($aChallenge['2fa_expires']) &&
                !isset($aChallenge['member_id'])
        ));

        $oUser = $this->createMock(UserCore::class);
        $oUser->expects(self::once())->method('checkAccountStatus')->with($oProfile)->willReturn(true);
        $oUser->expects(self::never())->method('setAuth');

        $this->invokeLogin(
            $this->createController(
                $oRest,
                $this->createLoggedInModel($oProfile),
                $oUser,
                $oSession,
                false,
                true
            )
        );
    }

    private function createRest(string $sBody): Rest
    {
        $oRest = $this->createMock(Rest::class);
        $oRest->method('getRequestMethod')->willReturn('POST');
        $oRest->method('getBody')->willReturn($sBody);

        return $oRest;
    }

    private function createLoggedInModel(\stdClass $oProfile, bool|int $mLoginStatus = true): UserCoreModel
    {
        $oProfile->password ??= self::currentPasswordHash();
        $oModel = $this->createStub(UserCoreModel::class);
        $oModel->method('login')->willReturn($mLoginStatus);
        $oModel->method('getId')->willReturn(42);
        $oModel->method('readProfile')->willReturn($oProfile);

        return $oModel;
    }

    private static function currentPasswordHash(): string
    {
        static $sPasswordHash;

        return $sPasswordHash ??= Security::hashPwd('test-password');
    }

    private function createController(
        Rest $oRest,
        UserCoreModel $oModel,
        UserCore $oUser,
        Session $oSession,
        bool $bSmsVerificationEligible = false,
        bool $bTwoFactorAuthEnabled = false,
        bool $loginAttemptAllowed = true,
        ?\stdClass $attemptState = null,
        bool $captchaRequired = false,
        bool $captchaAnswerValid = true
    ): UserController {
        require_once PH7_PATH_SYS_MOD . 'api/controllers/MainController.php';
        require_once PH7_PATH_SYS_MOD . 'api/controllers/UserController.php';

        return new class(
            $oRest,
            $oModel,
            $oUser,
            $oSession,
            $bSmsVerificationEligible,
            $bTwoFactorAuthEnabled,
            $loginAttemptAllowed,
            $captchaRequired,
            $captchaAnswerValid,
            $attemptState ?? new \stdClass()
        ) extends UserController {
            public function __construct(
                Rest $oRest,
                UserCoreModel $oModel,
                UserCore $oUser,
                Session $oSession,
                private bool $bSmsVerificationEligible,
                private bool $bTwoFactorAuthEnabled,
                private bool $loginAttemptAllowed,
                private bool $captchaRequired,
                private bool $captchaAnswerValid,
                private \stdClass $attemptState
            ) {
                $this->oRest = $oRest;
                $this->oUserModel = $oModel;
                $this->oUser = $oUser;
                $this->session = $oSession;
                $this->attemptState->failureRecorded = false;
                $this->attemptState->cleared = false;
                $this->attemptState->allowedCheck = false;
                $this->attemptState->captchaFailuresCleared = false;
                $this->attemptState->captchaFailureIncremented = false;
                $this->attemptState->locationChecked = false;
            }

            protected function isSmsVerificationEligible(\stdClass $oUserData): bool
            {
                return $this->bSmsVerificationEligible;
            }

            protected function isTwoFactorAuthEnabled(int $iProfileId): bool
            {
                return $this->bTwoFactorAuthEnabled;
            }

            protected function isLoginAttemptAllowed(string $sEmail, SecurityModel $oSecurityModel): bool
            {
                $this->attemptState->allowedCheck = true;
                $this->attemptState->checkedEmail = $sEmail;

                return $this->loginAttemptAllowed;
            }

            protected function recordLoginAttemptFailure(SecurityModel $oSecurityModel): void
            {
                $this->attemptState->failureRecorded = true;
            }

            protected function clearLoginAttempts(SecurityModel $oSecurityModel): void
            {
                $this->attemptState->cleared = true;
            }

            protected function getLoginAttemptTimeDelay(): int
            {
                return 15;
            }

            protected function isCaptchaRequired(): bool
            {
                return $this->captchaRequired;
            }

            protected function validateCaptchaAnswer(string $sCaptchaAnswer): bool
            {
                        $this->attemptState->captchaValidated = true;
                        $this->attemptState->captchaAnswer = $sCaptchaAnswer;

                        return $this->captchaAnswerValid;
                    }

            protected function incrementCaptchaFailures(): void
            {
                $this->attemptState->captchaFailureIncremented = true;
            }

            protected function clearCaptchaFailures(): void
            {
                $this->attemptState->captchaFailuresCleared = true;
            }

            protected function sendSuspiciousLocationAlertIfNeeded(int $iProfileId, \stdClass $oUserData): void
            {
                $this->attemptState->locationChecked = true;
            }
        };
    }

    private function expectLoginFailure(Rest $oRest, string $sMessage, int $iStatus): void
    {
        $oRest->expects(self::once())->method('response')->with(
            self::callback(
                static fn (string $sBody): bool => json_decode($sBody, true, 512, JSON_THROW_ON_ERROR) === [
                    'status' => 'failed',
                    'msg' => $sMessage
                ]
            ),
            $iStatus
        );
    }

    private function invokeLogin(UserController $oController): void
    {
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

    private function loginBody(?string $sCaptcha = null): string
    {
        $aData = [
            'email' => 'member@example.com',
            'password' => 'test-password',
            'extra' => 'unrelated field'
        ];
        if ($sCaptcha !== null) {
            $aData['captcha'] = $sCaptcha;
        }

        return json_encode($aData, JSON_THROW_ON_ERROR);
    }
}
