<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2020, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PFBC\Element\Button;
use PFBC\Element\CCaptcha;
use PFBC\Element\Hidden;
use PFBC\Element\HTMLExternal;
use PFBC\Element\Textarea;
use PFBC\Element\Textbox;
use PFBC\Element\Token;
use PFBC\Validation\Str;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Request\Http as HttpRequest;
use PH7\Framework\Url\Header;

class MailForm
{
    private const SUBJECT_MAX_LENGTH = 30;

    public static function display()
    {
        if (isset($_POST['submit_compose_mail'])) {
            // Delivery checks run after field validation. Keep the draft until the message is saved.
            if (\PFBC\Form::isValid('form_compose_mail', false)) {
                new MailFormProcess();
            }

            Header::redirect();
        }

        $oHttpRequest = new HttpRequest();
        $sRecipient = $oHttpRequest->get('recipient');

        $oForm = new \PFBC\Form('form_compose_mail');
        $oForm->configure(['action' => '']);
        $oForm->addElement(new Hidden('submit_compose_mail', 'form_compose_mail'));
        $oForm->addElement(new Token('compose_mail'));
        $oForm->addElement(
            new Textbox(
                t('Recipient:'),
                'recipient',
                [
                    'id' => 'recipient',
                    'value' => $sRecipient,
                    'required' => 1
                ]
            )
        );
        $oForm->addElement(
            new Textbox(
                t('Subject:'),
                'title',
                [
                    'id' => 'str_title',
                    'onblur' => 'CValid(this.value,this.id,2,' . self::SUBJECT_MAX_LENGTH . ')',
                    'value' => self::getSubjectValue($oHttpRequest),
                    'validation' => new Str(2, self::SUBJECT_MAX_LENGTH),
                    'required' => 1
                ]
            )
        );
        $oForm->addElement(new HTMLExternal('<span class="input_error str_title"></span>'));
        $oForm->addElement(
            new Textarea(
                t('Message:'),
                'message',
                [
                    'id' => 'str_msg',
                    'onblur' => 'CValid(this.value,this.id,2,2500)',
                    'placeholder' => !empty($sRecipient) ? t('Say something nice to %0% 😊', $sRecipient) : t('Say something nice 😊'),
                    'value' => $oHttpRequest->get('message'),
                    'validation' => new Str(2, 2500),
                    'required' => 1
                ]
            )
        );
        $oForm->addElement(new HTMLExternal('<span class="input_error str_msg"></span>'));

        unset($oHttpRequest);

        if (!AdminCore::auth() && DbConfig::getSetting('isCaptchaMail')) {
            $oForm->addElement(
                new CCaptcha(
                    t('Captcha'),
                    'captcha',
                    [
                        'id' => 'ccaptcha',
                        'onkeyup' => 'CValid(this.value, this.id)',
                        'description' => t('Enter the below code:')
                    ]
                )
            );
            $oForm->addElement(new HTMLExternal('<span class="input_error ccaptcha"></span>'));
        }

        $oForm->addElement(new Button(t('Send'), 'submit', ['icon' => 'mail-closed']));
        $oForm->addElement(
            new HTMLExternal(
                '<script src="' . PH7_URL_STATIC . PH7_JS . 'validate.js"></script><script src="' . PH7_URL_STATIC . PH7_JS . 'autocompleteUsername.js"></script>'
            )
        );
        $oForm->render();
    }

    private static function getSubjectValue(HttpRequest $oHttpRequest): string
    {
        if (!$oHttpRequest->getExists('title')) {
            return '';
        }

        $sSubject = str_replace('-', ' ', $oHttpRequest->get('title'));
        $sReply = t('RE: ') . $sSubject;

        return mb_strlen($sReply, PH7_ENCODING) <= self::SUBJECT_MAX_LENGTH ? $sReply : $sSubject;
    }
}
