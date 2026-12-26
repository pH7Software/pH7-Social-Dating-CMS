<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Mail\Mail;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Str\Str;

/** For "user" and "affiliate" module **/
class ResendActivationCoreFormProcess extends Form
{
    public function __construct(string $sTable)
    {
        parent::__construct();

        $sMail = $this->httpRequest->post('mail');

        if (!(new ExistCoreModel())->email($sMail, $sTable)) {
            \PFBC\Form::setError(
                'form_resend_activation',
                t('Oops, this "%0%" is not associated with any %site_name% accounts. Make sure you entered the same email used when creating your account.', escape(substr($sMail, 0, PH7_MAX_EMAIL_LENGTH)))
            );
        } else {
            if (!$mHash = (new UserCoreModel())->getHashValidation($sMail, $sTable)) {
                \PFBC\Form::setError('form_resend_activation', t('Oops! Your account is already activated.'));
            } else {
                $bRet = $this->sendMail($mHash, $sTable);

                if ($bRet) {
                    \PFBC\Form::setSuccess('form_resend_activation', t('Your activation link has been emailed to you.'));
                } else {
                    \PFBC\Form::setError('form_resend_activation', Form::errorSendingEmail());
                }
            }
        }
    }

    /**
     * Send the confirmation email.
     *
     * @param \stdClass $oHash  user data from the DB
     * @param string    $sTable table name
     */
    protected function sendMail(\stdClass $oHash, string $sTable): bool
    {
        $bIsAffiliate = $sTable === DbTableName::AFFILIATE;
        $sMod = $bIsAffiliate ? 'affiliate' : 'user';
        $sActivateLink = Uri::get($sMod, 'account', 'activate') . PH7_SH . $oHash->email . PH7_SH . $oHash->hashValidation;
        $sSubject = $bIsAffiliate
            ? t('Activate your affiliate account on %site_name%')
            : t('Activate your member account on %site_name%');

        $this->view->content = '<a href="' . (new Str())->escapeAttribute($sActivateLink) . '" ' .
            'style="display:inline-block;padding:14px 18px;background:#00689c;color:#fff;border-radius:5px;font-size:16px;font-weight:bold">' .
            escape($sSubject) . '</a><br /><br />' .
            '<span style="overflow-wrap:anywhere;word-break:break-all">' . escape($sActivateLink) . '</span>';
        $this->view->footer = t('If you did not request this link, you can ignore this email.');

        $sHtmlMessage = $this->view->parseMail(PH7_PATH_SYS . 'global/' . PH7_VIEWS . PH7_TPL_MAIL_NAME . '/tpl/mail/sys/core/resend_activation.tpl', $oHash->email);

        $aInfo = [
            'to' => $oHash->email,
            'subject' => $sSubject
        ];

        return (new Mail())->send($aInfo, $sHtmlMessage);
    }
}
