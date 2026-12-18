<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Date\CDateTime;
use PH7\Framework\Layout\Tpl\Engine\Templatable;
use PH7\Framework\Mail\Mail;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Str\Str;

class Report
{
    public const DESCRIPTION_MAX_LENGTH = 191;

    public const CONTENT_TYPES = [
        'user',
        'avatar',
        'mail',
        'comment',
        'picture',
        'video',
        'forum',
        'note'
    ];

    private Templatable $oView;

    private string|bool $mStatus = false;

    public function __construct(Templatable $oView)
    {
        $this->oView = $oView;
    }

    /**
     * Add the fields into the database.
     */
    public function add(array $aData): self
    {
        if (self::isValidContentType($aData['type'] ?? null)
            && MessageReportReference::getMessageId((string)($aData['url'] ?? '')) === null
            && $this->areValidProfileIds($aData)
        ) {
            $this->mStatus = (new ReportModel())->add($aData);

            if ($this->mStatus === true) {
                if (DbConfig::getSetting('sendReportMail')) {
                    $this->sendMail($aData);
                }
            }
        }

        return $this;
    }

    public function addMessage(int $iReporterId, int $iMessageId, string $sDescription, string $sDate): self
    {
        if (!self::isValidMessageDescription($sDescription)) {
            return $this;
        }

        $this->mStatus = (new ReportModel())->addMessageReport($iReporterId, $iMessageId, $sDescription, $sDate);
        if ($this->mStatus === true && DbConfig::getSetting('sendReportMail')) {
            try {
                $this->oView->content = t('A member reported a private message. Sign in and open Reports to review it.');
                $this->sendNotification();
            } catch (\Exception) {
                // The report has already been saved. A mail failure must not invite a second submission.
                error_log('The private message report notification could not be sent.');
            }
        }

        return $this;
    }

    public static function isValidMessageDescription(string $sDescription): bool
    {
        return trim($sDescription) !== ''
            && mb_check_encoding($sDescription, 'UTF-8')
            && mb_strlen($sDescription, 'UTF-8') <= self::DESCRIPTION_MAX_LENGTH;
    }

    public static function isValidContentType(mixed $mType): bool
    {
        return is_string($mType) && in_array($mType, self::CONTENT_TYPES, true);
    }

    /**
     * Get status.
     *
     * @return string|bool Text of the statute or boolean
     */
    public function get()
    {
        return $this->mStatus;
    }

    /**
     * @param array $aData report's details
     *
     * @return bool number of recipients who were accepted for delivery
     */
    protected function sendMail(array $aData): bool
    {
        $oUser = new UserCore();
        $oUserModel = new UserCoreModel();
        $sReporterUsername = $oUserModel->getUsername($aData['reporter_id']);
        $sSpammerUsername = $oUserModel->getUsername($aData['spammer_id']);
        $sDate = (new CDateTime())->get($aData['date'])->dateTime();
        $oStr = new Str();
        $sReporterProfileUrl = $oStr->escapeAttribute($oUser->getProfileLink($sReporterUsername));
        $sSpammerProfileUrl = $oStr->escapeAttribute($oUser->getProfileLink($sSpammerUsername));
        $sReporterUsername = escape((string)$sReporterUsername);
        $sSpammerUsername = escape((string)$sSpammerUsername);
        $sContentType = escape((string)$aData['type']);
        $sReportUrl = escape((string)$aData['url']);
        $sDescription = escape((string)$aData['desc']);
        $sDate = escape($sDate);

        $this->oView->content =
            t('Reporter:') . ' <b><a href="' . $sReporterProfileUrl . '">' . $sReporterUsername . '</a></b><br /><br /> ' .
            t('Reported member:') . ' <b><a href="' . $sSpammerProfileUrl . '">' . $sSpammerUsername . '</a></b><br /><br /> ' .
            t('Content Type:') . ' <b>' . $sContentType . '</b><br /><br /> ' .
            t('URL:') . ' <b>' . $sReportUrl . '</b><br /><br /> ' .
            t('Description of report:') . ' <b>' . $sDescription . '</b><br /><br /> ' .
            t('Date:') . ' <b>' . $sDate . '</b><br /><br />';

        unset($oUser, $oUserModel);

        return $this->sendNotification();
    }

    private function sendNotification(): bool
    {
        $sHtmlMessage = $this->oView->parseMail(
            PH7_PATH_SYS . 'global/' . PH7_VIEWS . PH7_TPL_MAIL_NAME . '/tpl/mail/sys/mod/report/abuse.tpl',
            DbConfig::getSetting('adminEmail')
        );

        $aInfo = [
            'subject' => t('Abuse report from %site_name%')
        ];

        return (new Mail())->send($aInfo, $sHtmlMessage);
    }

    private function areValidProfileIds(array $aData): bool
    {
        $oExistsModel = new ExistCoreModel();

        return $oExistsModel->id($aData['reporter_id']) && $oExistsModel->id($aData['spammer_id']);
    }
}
