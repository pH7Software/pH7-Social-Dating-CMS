<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2016-2024, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Error\CException\PH7InvalidArgumentException;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Mvc\Model\Security as SecurityModel;
use PH7\Framework\Mvc\Request\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Parse\Url;
use PH7\Framework\Security\Security;
use PH7\Framework\Url\Header;
use PH7\Link\Name as UrlName;
use RobThree\Auth\TwoFactorAuth as Authenticator;

class MainController extends Controller
{
    public const AUTHENTICATOR_IOS_APP_URL = 'https://itunes.apple.com/en/app/google-authenticator/id388497605';
    public const AUTHENTICATOR_ANDROID_APP_URL = 'https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2';

    public const TWO_FACTOR_SECRET_STRING_LENGTH = 10;
    public const WRONG_MODULE_ERROR_MESSAGE = 'Wrong "%s" module!';
    public const BACKUP_FILE_EXT = '.txt';

    private TwoFactorAuthModel $o2FactorModel;
    private Authenticator $oAuthenticator;

    private string $sMod;
    private int $iIsEnabled;
    private int $iProfileId;

    public function __construct()
    {
        parent::__construct();

        $this->oAuthenticator = TwoFactorAuthCore::createAuthenticator($this->registry->site_url);
    }

    public function setup(string $sMod = ''): void
    {
        $this->sMod = $sMod;
        $this->checkMod();
        $bAuthenticated = match ($sMod) {
            'user' => UserCore::auth(),
            'affiliate' => AffiliateCore::auth(),
            PH7_ADMIN_MOD => AdminCore::auth()
        };
        if (!$bAuthenticated) {
            Header::redirect(TwoFactorAuthCore::getLoginUrl($sMod), t('Please sign in first.'), Design::ERROR_TYPE);

            return;
        }

        $this->iProfileId = $this->getProfileId();
        $this->o2FactorModel = new TwoFactorAuthModel($this->sMod);

        $this->view->page_title = $this->view->h2_title = t('Two-Factor Authentication');
        $this->view->mod = $this->sMod;

        $this->iIsEnabled = (int)$this->o2FactorModel->isEnabled($this->iProfileId);
        $this->view->is_enabled = $this->iIsEnabled;
        $this->view->show_key = false;
        $bChange = $this->httpRequest->postExists('status');
        $bBackup = $this->httpRequest->postExists('get_backup_code');
        if (!$bChange && !$bBackup && !$this->httpRequest->postExists('show_key')) {
            $this->output();

            return;
        }

        $this->requireActionToken('two-factor-auth', 'main', 'setup/' . $this->sMod);
        if (!$this->confirmCurrentPassword()) {
            Header::redirect(
                Uri::get('two-factor-auth', 'main', 'setup', $this->sMod),
                t("Your current password isn't correct."),
                Design::ERROR_TYPE
            );

            return;
        }

        if ($bChange) {
            $this->update2FaStatus();
            $this->view->is_enabled = $this->iIsEnabled;
        }
        if (!$this->iIsEnabled) {
            $this->output();

            return;
        }

        $sSecret = $this->o2FactorModel->getSecret($this->iProfileId);

        // If not setup yet, create a new 2FA secret code for the profile
        if (!$this->isTwoFactorSet($sSecret)) {
            $sSecret = $this->oAuthenticator->createSecret();
            $this->o2FactorModel->setSecret($sSecret, $this->iProfileId);
        }

        if ($bBackup) {
            $this->download($sSecret);
            exit;
        }

        header('Cache-Control: private, no-store');
        $this->view->show_key = true;
        $this->view->authenticator_ios_app_url = self::AUTHENTICATOR_IOS_APP_URL;
        $this->view->authenticator_android_app_url = self::AUTHENTICATOR_ANDROID_APP_URL;
        $this->view->qr_core = $this->oAuthenticator->getQRCodeImageAsDataUri($this->getAuthenticatorName(), $sSecret, 240);

        $this->output();
    }

    private function confirmCurrentPassword(): bool
    {
        $sPassword = $this->httpRequest->post('current_password', Http::NO_CLEAN, false);
        if (!is_string($sPassword) || $sPassword === '' || ($this->sMod === 'user' && UserCore::isAdminLoggedAs())) {
            return false;
        }

        $oProfile = $this->o2FactorModel->getAuthProfile($this->iProfileId);
        if (!$oProfile || empty($oProfile->password) || empty($oProfile->email)) {
            return false;
        }

        $oSecurity = new SecurityModel();
        if (!LoginAttemptCore::isAllowed($this->sMod, $oProfile->email, $this->view, $oSecurity, true)) {
            return false;
        }
        if (!Security::checkPwd($sPassword, $oProfile->password)) {
            LoginAttemptCore::recordFailure($this->sMod, $oSecurity, true);

            return false;
        }

        LoginAttemptCore::clear($this->sMod, $oSecurity);

        return true;
    }

    public function verificationCode(string $sMod = ''): void
    {
        $this->sMod = $sMod;
        $this->checkMod();

        $this->view->page_title = $this->view->h2_title = t('Verification Code - Two-Factor Authentication');
        $this->output();
    }

    /**
     * Download the authenticator setup key for secure offline backup.
     *
     * @param string $sSecret the 2FA secret
     */
    private function download(string $sSecret): void
    {
        $sFileName = '2FA-setup-key-' . $this->sMod . '-' . Url::clean($this->registry->site_name) . self::BACKUP_FILE_EXT;
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        header('Content-Disposition: attachment; filename=' . $sFileName);
        $sBackupText = $this->getSetupKeyBackupMessage($sSecret);

        echo $sBackupText;
    }

    /**
     * @param string $sSecret the 2FA secret code
     */
    private function getSetupKeyBackupMessage(string $sSecret): string
    {
        $sTxtMsg = t('AUTHENTICATOR SETUP KEY - %site_url% | %0%', $this->sMod) . "\r\n\r\n";
        $sTxtMsg .= t('Setup key: %0%', $sSecret) . "\r\n\r\n";
        $sTxtMsg .= t('To restore your authenticator, add this key to an authenticator app. Then sign in with your password and the current six-digit code.') . "\r\n\r\n";
        $sTxtMsg .= t('This is not a one-time recovery code. Keep this key offline and never share it: it can generate your sign-in codes.') . "\r\n\r\n";
        $sTxtMsg .= t('Generated on: %0%', $this->dateTime->get()->date()) . "\r\n\r\n";
        $sTxtMsg .= t('Regards, %site_name%') . "\r\n";
        $sTxtMsg .= '-----' . "\r\n";
        $sTxtMsg .= t('Powered by "pH7Builder.com" software.') . "\r\n";

        return $sTxtMsg;
    }

    /**
     * Get Session Profile ID.
     *
     * @throws PH7InvalidArgumentException explanatory message if the specified module is wrong
     */
    private function getProfileId(): int
    {
        switch ($this->sMod) {
            case 'user':
                return (int)$this->session->get('member_id');
            case 'affiliate':
                return (int)$this->session->get('affiliate_id');
            case PH7_ADMIN_MOD:
                return (int)$this->session->get('admin_id');
            default:
                throw new PH7InvalidArgumentException(sprintf(self::WRONG_MODULE_ERROR_MESSAGE, $this->sMod));
        }
    }

    /**
     * Turn on/off Two-Factor authentication.
     */
    private function update2FaStatus(): void
    {
        $this->iIsEnabled = ($this->iIsEnabled === 1) ? 0 : 1; // Get the opposite value (if 1 so 0 | if 0 so 1)

        $this->o2FactorModel->setStatus($this->iIsEnabled, $this->iProfileId);
    }

    /**
     * Generate an Authenticator Name for the QR code.
     * Note: I don't use the site name because it might include invalid characters.
     *
     * @return string unique Authenticator Name for the site
     */
    private function getAuthenticatorName(): string
    {
        return str_replace('/', '-', UrlName::parse($this->registry->site_url)) . '-' . $this->sMod;
    }

    /**
     * @param string $sSecret the 2FA secret code
     */
    private function isTwoFactorSet($sSecret): bool
    {
        return !empty($sSecret) && strlen($sSecret) > self::TWO_FACTOR_SECRET_STRING_LENGTH;
    }

    private function checkMod(): void
    {
        if (!$this->isModValid()) {
            Header::redirect(
                $this->registry->site_url,
                t('No module found!'),
                Design::ERROR_TYPE
            );
        }
    }

    private function isModValid(): bool
    {
        $aValidMods = [
            'user',
            'affiliate',
            PH7_ADMIN_MOD
        ];

        return in_array($this->sMod, $aValidMods, true);
    }
}
