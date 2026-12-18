<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2013-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Report / Controller
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Request\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\CSRF\Token;
use PH7\Framework\Url\Header;

class MainController extends Controller
{
    public function abuse(): void
    {
        $this->view->page_title = t('Report Abuse/Content');

        $this->output();
    }

    public function message(mixed $mId = null): void
    {
        $iMessageId = MessageReportReference::parseMessageId($mId);
        if ($iMessageId === null || !UserCore::auth() || !SysMod::isEnabled('mail')) {
            $this->displayPageNotFound(t('That message was not found.'));

            return;
        }

        $iReporterId = (int)$this->session->get('member_id');
        $oToken = new Token();
        $sTokenName = 'report_private_message_' . $iMessageId;
        $sDescription = '';

        if ($this->httpRequest->getMethod() === Http::METHOD_POST) {
            $mDescription = $this->httpRequest->post('description', Http::NO_CLEAN);
            $sDescription = is_string($mDescription) ? trim($mDescription) : '';
            $this->view->report_error = $this->submitMessageReport(
                $iReporterId,
                $iMessageId,
                $sDescription,
                $oToken,
                $sTokenName
            );
        }

        if ((new ReportModel())->getMessageForReport($iReporterId, $iMessageId) === null) {
            $this->displayPageNotFound(t('That message was not found.'));

            return;
        }

        $this->view->page_title = $this->view->h1_title = t('Report message');
        $this->view->report_form_url = Uri::get('report', 'main', 'message', $iMessageId);
        $this->view->report_token = $oToken->generate($sTokenName);
        $this->view->report_description = mb_check_encoding($sDescription, 'UTF-8')
            ? mb_substr($sDescription, 0, Report::DESCRIPTION_MAX_LENGTH, 'UTF-8')
            : '';
        $this->view->report_description_max_length = Report::DESCRIPTION_MAX_LENGTH;

        $this->output();
    }

    private function submitMessageReport(
        int $iReporterId,
        int $iMessageId,
        string $sDescription,
        Token $oToken,
        string $sTokenName
    ): string {
        $mToken = $this->httpRequest->post('security_token', Http::NO_CLEAN);
        if (!is_string($mToken) || $mToken === '' || !$oToken->check($sTokenName, $mToken)) {
            return Form::errorTokenMsg();
        }

        if (!Report::isValidMessageDescription($sDescription)) {
            return t('Enter a reason using at most %0% characters.', Report::DESCRIPTION_MAX_LENGTH);
        }

        try {
            $mStatus = (new Report($this->view))->addMessage(
                $iReporterId,
                $iMessageId,
                $sDescription,
                $this->dateTime->get()->dateTime('Y-m-d H:i:s')
            )->get();
        } catch (\PDOException) {
            error_log('The private message report could not be saved.');
            $mStatus = false;
        }

        if ($mStatus === true || $mStatus === ReportModel::ALREADY_REPORTED) {
            $sMessage = $mStatus === true
                ? t('Your report has been submitted for review.')
                : t('You already submitted a report.');
            Header::redirect(Uri::get('mail', 'main', 'inbox'), $sMessage);
        }

        return t('We could not submit your report. Please try again.');
    }
}
