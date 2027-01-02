<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2022, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / User / Form / Processing
 */

declare(strict_types=1);

namespace PH7;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Geo\Ip\Geo;
use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Model\Security as SecurityModel;
use PH7\Framework\Mvc\Request\Http as HttpRequest;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\Security;
use PH7\Framework\Security\Validate\Validate;
use PH7\Framework\Url\Header;
use stdClass;

class LoginFormProcess extends Form implements LoginableForm
{
    private const BRUTE_FORCE_SLEEP_DELAY = 1;

    private UserCoreModel $oUserModel;

    public function __construct()
    {
        $sUrlRelocateAfterLogin = Uri::get('user', 'account', 'index');
        parent::__construct();
        $this->oUserModel = new UserCoreModel;
        $oSecurityModel = new SecurityModel;
        $sEmail = $this->httpRequest->post('mail');
        $sPassword = $this->httpRequest->post('password', HttpRequest::NO_CLEAN);
        $iTimeDelay = LoginAttemptCore::getTimeDelay('user');

        if (!LoginAttemptCore::isAllowed('user', $sEmail, $this->view, $oSecurityModel)) {
            \PFBC\Form::setError('form_login_user', Form::loginAttemptsExceededMsg($iTimeDelay));
            return;
        }

        $oUserData = $this->oUserModel->authenticateMember($sEmail, $sPassword);
        if (is_int($oUserData)) {
            $this->handleLoginFailure($oUserData, $sEmail, $oSecurityModel);

            return;
        }

        $iProfileId = (int)$oUserData->profileId;
        $sNewHash = Security::pwdNeedsRehash($sPassword, $oUserData->password);
        if ($sNewHash !== false) {
            if (!$this->oUserModel->rehashMemberPassword($iProfileId, $oUserData->password, $sNewHash)) {
                $this->handleLoginFailure(CredentialStatusCore::INCORRECT_PASSWORD_IN_DB, $sEmail, $oSecurityModel);

                return;
            }
            $oUserData->password = $sNewHash;
        }

        LoginAttemptCore::clear('user', $oSecurityModel);
        $this->session->remove('captcha_user_enabled');

        // Check if the country the user logged in is different from the last time.
        $sLocationName = Geo::getCountry();
        if ($this->isForeignLocation($iProfileId, $sLocationName)) {
            SecurityCore::sendSuspiciousLocationAlert(
                $sLocationName,
                $oUserData,
                $this->browser,
                $this->view
            );
        }

        if ($this->httpRequest->postExists(RememberMeCore::CHECKBOX_FIELD_NAME)) {
            $this->session->set(RememberMeCore::STAY_LOGGED_IN_REQUESTED, 1);
        } else {
            $this->session->remove(RememberMeCore::STAY_LOGGED_IN_REQUESTED);
        }

        if ($this->isSmsVerificationEligible($oUserData)) {
            SmsVerificationCore::beginChallenge($this->session, (int)$iProfileId);
            $this->redirectToSmsVerification();
        }

        $oUser = new UserCore;
        if (true !== ($mStatus = $oUser->checkAccountStatus($oUserData))) {
            \PFBC\Form::setError('form_login_user', $mStatus);
            return;
        }

        $o2FactorModel = new TwoFactorAuthCoreModel('user');
        if ($o2FactorModel->isEnabled($iProfileId)) {
            TwoFactorAuthCore::beginChallenge($this->session, 'user', (int)$iProfileId, $oUserData->password);
            $this->redirectToTwoFactorAuth();
            return;
        }

        $oRememberMe = new RememberMeCore;
        if ($oRememberMe->isEligible($this->session)) {
            $oRememberMe->enableSession($oUserData);
        }
        unset($oRememberMe);

        $oUser->setAuth(
            $oUserData,
            $this->oUserModel,
            $this->session,
            $oSecurityModel
        );

        Header::redirect(
            $sUrlRelocateAfterLogin,
            t('You are successfully logged in!')
        );
    }

    /**
     * Handles login failure logic for incorrect email or password.
     */
    private function handleLoginFailure(int $iLoginStatus, string $sEmail, SecurityModel $oSecurityModel): void
    {
        $this->preventBruteForce(self::BRUTE_FORCE_SLEEP_DELAY);
        if ($iLoginStatus === CredentialStatusCore::INCORRECT_EMAIL_IN_DB) {
            $this->enableCaptcha();
            \PFBC\Form::setError(
                'form_login_user',
                t('Oops! "%0%" is not associated with any %site_name% accounts.', escape(substr($sEmail, 0, PH7_MAX_EMAIL_LENGTH)))
            );
            $oSecurityModel->addLoginLog(
                $sEmail,
                'Guest',
                'No Password',
                'Failed! Incorrect Username'
            );
        } elseif ($iLoginStatus === CredentialStatusCore::INCORRECT_PASSWORD_IN_DB) {
            $oSecurityModel->addLoginLog(
                $sEmail,
                'Guest',
                '*****',
                'Failed! Incorrect Password'
            );
            LoginAttemptCore::recordFailure('user', $oSecurityModel);
            $this->enableCaptcha();
            $sWrongPwdTxt = t('Oops! This password you entered is incorrect.') . '<br />';
            $sWrongPwdTxt .= t('Please try again (make sure your caps lock is off).') . '<br />';
            $sWrongPwdTxt .= t('Forgot your password? <a href="%0%">Request a new one</a>.', Uri::get('lost-password', 'main', 'forgot', 'user'));
            \PFBC\Form::setError('form_login_user', $sWrongPwdTxt);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function updatePwdHashIfNeeded(string $sPassword, string $sUserPasswordHash, string $sEmail): void
    {
        if (Security::pwdNeedsRehash($sPassword, $sUserPasswordHash) !== false) {
            $this->oUserModel->changePassword($sEmail, $sPassword, DbTableName::MEMBER);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function enableCaptcha(): void
    {
        $iNumberAttempts = (int)$this->session->get('captcha_user_enabled');
        $this->session->set('captcha_user_enabled', ++$iNumberAttempts);
    }

    /**
     * @param int $iProfileId
     * @param string|null $sLocationName
     */
    public function isForeignLocation(int $iProfileId, ?string $sLocationName): bool
    {
        if ($sLocationName === null || $sLocationName === '') {
            return false;
        }

        $sLatestUsedIp = $this->oUserModel->getLastUsedIp($iProfileId);

        if (!empty($sLatestUsedIp) && (new Validate)->ip($sLatestUsedIp)) {
            return Geo::getCountry($sLatestUsedIp) !== $sLocationName;
        }

        return false;
    }

    private function isSmsVerificationEligible(stdClass $oUserData): bool
    {
        return (int)$oUserData->ban !== UserCore::BAN_STATUS &&
            $oUserData->active == RegistrationCore::SMS_ACTIVATION &&
            SysMod::isEnabled('sms-verification');
    }

    private function redirectToSmsVerification(): void
    {
        Header::redirect(
            Uri::get('sms-verification', 'main', 'send')
        );
    }

    private function redirectToTwoFactorAuth(): void
    {
        Header::redirect(
            Uri::get(
                'two-factor-auth',
                'main',
                'verificationcode',
                'user'
            )
        );
    }
}
