<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PFBC\Element\Button;
use PFBC\Element\CCaptcha;
use PFBC\Element\Checkbox;
use PFBC\Element\Email;
use PFBC\Element\Hidden;
use PFBC\Element\HTMLExternal;
use PFBC\Element\Password;
use PFBC\Element\Token;
use PH7\Framework\Session\Session;
use PH7\Framework\Url\Header;

class LoginForm implements Authenticable
{
    public const CAPTCHA_NUMBER_ATTEMPTS = 3;

    public static function display(): void
    {
        static::clearCurrentSessions();

        if (isset($_POST['submit_login_user'])) {
            if (\PFBC\Form::isValid('form_login_user')) {
                new LoginFormProcess();
            }

            Header::redirect();
        }

        $oForm = new \PFBC\Form('form_login_user');
        $oForm->configure(['action' => '']);
        $oForm->addElement(new Hidden('submit_login_user', 'form_login_user'));
        $oForm->addElement(new Token('login'));
        $oForm->addElement(new Email(t('Your Email:'), 'mail', [
            'autocomplete' => 'username',
            'id' => 'email_login',
            'required' => 1
        ], false));
        $oForm->addElement(new Password(t('Your Password:'), 'password', [
            'autocomplete' => 'current-password',
            'required' => 1
        ]));
        $oForm->addElement(new Checkbox('', RememberMeCore::CHECKBOX_FIELD_NAME, [1 => t('Stay signed in (for up to %0% days)', RememberMeCore::getRememberDurationInDays())]));

        if (static::isCaptchaEligible()) {
            $oForm->addElement(new CCaptcha(t('Captcha'), 'captcha', ['id' => 'ccaptcha', 'onkeyup' => 'CValid(this.value, this.id)', 'description' => t('Enter the below code:')]));
            $oForm->addElement(new HTMLExternal('<span class="input_error ccaptcha"></span>'));
            $oForm->addElement(new HTMLExternal('<script src="' . PH7_URL_STATIC . PH7_JS . 'validate.js"></script>'));
        }

        $oForm->addElement(self::submitButton());
        $oForm->render();
    }

    public static function submitButton(): Button
    {
        $sLabel = UserDesignCore::loginButtonLabel(t('Login'));

        return new Button(escape($sLabel), 'submit', ['icon' => 'key', 'value' => $sLabel]);
    }

    public static function isCaptchaEligible(): bool
    {
        return (new Session())->get('captcha_user_enabled') > self::CAPTCHA_NUMBER_ATTEMPTS;
    }

    public static function clearCurrentSessions(): void
    {
        if (AffiliateCore::auth() || AdminCore::auth()) {
            (new Session())->destroy();
        }
    }
}
