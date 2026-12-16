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

    public function message($mId = null): void
    {
        $iId = filter_var($mId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($iId === false || !UserCore::auth() || !SysMod::isEnabled('mail')) {
            $this->displayPageNotFound(t('That message was not found.'));

            return;
        }

        $iReporterId = (int)$this->session->get('member_id');
        $sFormUrl = Uri::get('report', 'main', 'message', $iId);
        $oToken = new Token();
        $sTokenName = 'report_private_message_' . $iId;
        $sDescription = '';

        if ($this->httpRequest->getMethod() === Http::METHOD_POST) {
            $mToken = $this->httpRequest->post('security_token', Http::NO_CLEAN);
            $mDescription = $this->httpRequest->post('description', Http::NO_CLEAN);
            $sDescription = is_string($mDescription) ? trim($mDescription) : '';

            if (!is_string($mToken) || $mToken === '' || !$oToken->check($sTokenName, $mToken)) {
                $this->view->report_error = Form::errorTokenMsg();
            } elseif (!Report::isValidMessageDescription($sDescription)) {
                $this->view->report_error = t('Enter a reason using at most %0% characters.', Report::DESCRIPTION_MAX_LENGTH);
            } else {
                try {
                    $mStatus = (new Report($this->view))->addMessage(
                        $iReporterId,
                        $iId,
                        $sDescription,
                        $this->dateTime->get()->dateTime('Y-m-d H:i:s')
                    )->get();
                    if ($mStatus === true || $mStatus === 'already_reported') {
                        $sMessage = $mStatus === true
                            ? t('Your report has been submitted for review.')
                            : t('You already submitted a report.');
                        Header::redirect(Uri::get('mail', 'main', 'inbox'), $sMessage);
                    }
                } catch (\PDOException) {
                    error_log('The private message report could not be saved.');
                }

                $this->view->report_error = t('We could not submit your report. Please try again.');
            }
        }

        if ((new ReportModel())->getMessageForReport($iReporterId, $iId) === null) {
            $this->displayPageNotFound(t('That message was not found.'));

            return;
        }

        $this->view->page_title = $this->view->h1_title = t('Report message');
        $this->view->report_form_url = $sFormUrl;
        $this->view->report_token = $oToken->generate($sTokenName);
        $this->view->report_description = mb_check_encoding($sDescription, 'UTF-8')
            ? mb_substr($sDescription, 0, Report::DESCRIPTION_MAX_LENGTH, 'UTF-8')
            : '';
        $this->view->report_description_max_length = Report::DESCRIPTION_MAX_LENGTH;

        $this->output();
    }
}
