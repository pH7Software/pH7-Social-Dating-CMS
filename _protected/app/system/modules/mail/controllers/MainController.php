<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Datatype\Type;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Layout\Html\Security;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Navigation\Page;
use PH7\Framework\Security\CSRF\Token;
use PH7\Framework\Url\Header;

class MainController extends Controller
{
    use BulkAction;

    public const EMAILS_PER_PAGE = 10;

    /** @var MailModel */
    protected $oMailModel;

    /** @var Page */
    protected $oPage;

    /** @var string */
    protected $sTitle;

    /** @var string */
    protected $sMsg;

    /** @var int */
    protected $iTotalMails;

    /** @var int */
    private $iProfileId;

    /** @var bool */
    private $bAdminLogged;

    /** @var bool */
    private $bStatus;

    public function __construct()
    {
        parent::__construct();

        $this->oMailModel = new MailModel();
        $this->oPage = new Page();
        $this->iProfileId = $this->session->get('member_id');
        $this->bAdminLogged = (AdminCore::auth() && !UserCore::auth());

        $this->view->avatarDesign = new AvatarDesignCore(); // Avatar Design Class
        $this->view->designSecurity = new Security(); // Security Design Class

        $this->view->csrf_token = (new Token())->generate('mail');

        $this->view->member_id = $this->iProfileId;

        $this->addAssetFiles();
    }

    public function index()
    {
        Header::redirect(
            Uri::get('mail', 'main', 'inbox')
        );
    }

    public function compose()
    {
        // Add JS file for the Ajax autocomplete usernames list.
        $this->design->addJs(PH7_STATIC . PH7_JS, 'autocompleteUsername.js');
        $this->view->page_title = t('Messages : Compose new message');
        $this->view->h2_title = t('Compose a new message');

        $this->output();
    }

    public function inbox()
    {
        $this->view->mailbox_type = MailModel::INBOX;

        /* Default title * */
        $this->sTitle = t('Messages');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;

        if ($this->httpRequest->getExists('id')) {
            $oMsg = $this->oMailModel->readMsg($this->iProfileId, $this->httpRequest->get('id'));

            if (empty($oMsg)) {
                $this->sTitle = t('No Messages Found!');
                $this->notFound();
            } else {
                $this->setRead($oMsg);

                $this->view->page_title = $oMsg->title . ' - ' . $this->view->page_title;
                $this->view->msg = $oMsg;
            }

            $this->manualTplInclude('msg.inc.tpl');
        } else {
            $this->iTotalMails = $this->oMailModel->search(
                '',
                true,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                null,
                null,
                $this->iProfileId,
                MailModel::INBOX
            );
            $this->view->total_pages = $this->oPage->getTotalPages(
                $this->iTotalMails,
                self::EMAILS_PER_PAGE
            );
            $this->view->current_page = $this->oPage->getCurrentPage();
            $aMail = $this->oMailModel->search(
                '',
                false,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                $this->oPage->getFirstItem(),
                $this->oPage->getNbItemsPerPage(),
                $this->iProfileId,
                MailModel::INBOX
            );

            if (empty($aMail)) {
                $this->sTitle = t('No messages in your inbox');
                $this->notFound();
                // We modify the default error message
                $this->view->error = t("You don't have any new messages ☹ Go <a href='%0%'>speak with others</a>!", Uri::get('user', 'browse', 'index'));
            } else {
                $this->view->msgs = $aMail;
            }

            $this->manualTplInclude('msglist.inc.tpl');
        }

        $this->output();
    }

    public function outbox()
    {
        $this->view->mailbox_type = MailModel::OUTBOX;

        $this->sTitle = t('Messages : Sent');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;

        if ($this->httpRequest->getExists('id')) {
            $oMsg = $this->oMailModel->readSentMsg($this->iProfileId, $this->httpRequest->get('id'));

            if (empty($oMsg)) {
                $this->sTitle = t('Empty!');
                $this->notFound();
            } else {
                $this->view->page_title = $oMsg->title . ' - ' . $this->view->page_title;
                $this->view->msg = $oMsg;
            }

            $this->manualTplInclude('msg.inc.tpl');
        } else {
            $this->iTotalMails = $this->oMailModel->search(
                '',
                true,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                null,
                null,
                $this->iProfileId,
                MailModel::OUTBOX
            );
            $this->view->total_pages = $this->oPage->getTotalPages(
                $this->iTotalMails,
                self::EMAILS_PER_PAGE
            );
            $this->view->current_page = $this->oPage->getCurrentPage();
            $aMail = $this->oMailModel->search(
                '',
                false,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                $this->oPage->getFirstItem(),
                $this->oPage->getNbItemsPerPage(),
                $this->iProfileId,
                MailModel::OUTBOX
            );

            if (empty($aMail)) {
                $this->sTitle = t('Not Found!');
                $this->notFound();
                // We modify the default error message
                $this->view->error = t('No messages found.');
            } else {
                $this->view->msgs = $aMail;
            }

            $this->manualTplInclude('msglist.inc.tpl');
        }

        $this->output();
    }

    public function trash()
    {
        $this->view->mailbox_type = MailModel::TRASH;

        $this->sTitle = t('Messages : Trash');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;

        if ($this->httpRequest->getExists('id')) {
            $oMsg = $this->oMailModel->readTrashMsg($this->iProfileId, $this->httpRequest->get('id'));

            if (empty($oMsg)) {
                $this->sTitle = t('Empty!');
                $this->notFound();
            } else {
                $this->setRead($oMsg);

                $this->view->page_title = $oMsg->title . ' - ' . $this->view->page_title;
                $this->view->msg = $oMsg;
            }

            $this->manualTplInclude('msg.inc.tpl');
        } else {
            $this->iTotalMails = $this->oMailModel->search(
                '',
                true,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                null,
                null,
                $this->iProfileId,
                MailModel::TRASH
            );
            $this->view->total_pages = $this->oPage->getTotalPages(
                $this->iTotalMails,
                self::EMAILS_PER_PAGE
            );
            $this->view->current_page = $this->oPage->getCurrentPage();
            $aMail = $this->oMailModel->search(
                '',
                false,
                SearchCoreModel::SEND_DATE,
                SearchCoreModel::DESC,
                $this->oPage->getFirstItem(),
                $this->oPage->getNbItemsPerPage(),
                $this->iProfileId,
                MailModel::TRASH
            );

            if (empty($aMail)) {
                $this->sTitle = t('Not Found!');
                $this->notFound();
                // We modify the default 404 error message
                $this->view->error = t('Trash is empty!');
            } else {
                $this->view->msgs = $aMail;
            }

            $this->manualTplInclude('msglist.inc.tpl');
        }

        $this->output();
    }

    public function search()
    {
        $this->sTitle = t('Messages - Search');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->output();
    }

    public function result()
    {
        $sKeywords = $this->httpRequest->get('looking', Type::STRING);
        $sOrder = $this->httpRequest->get('order');
        $iSort = $this->httpRequest->get('sort', Type::INTEGER);
        $iType = $this->httpRequest->get('where', Type::INTEGER);
        $aAllowedTypes = [MailModel::INBOX, MailModel::OUTBOX, MailModel::TRASH];

        if (!in_array($iType, $aAllowedTypes, true)) {
            $iType = MailModel::INBOX;
        }
        $this->view->mailbox_type = $iType;

        $this->iTotalMails = $this->oMailModel->search(
            $sKeywords,
            true,
            $sOrder,
            $iSort,
            null,
            null,
            $this->iProfileId,
            $iType
        );
        $this->view->total_pages = $this->oPage->getTotalPages(
            $this->iTotalMails,
            self::EMAILS_PER_PAGE
        );
        $this->view->current_page = $this->oPage->getCurrentPage();
        $aSearch = $this->oMailModel->search(
            $sKeywords,
            false,
            $sOrder,
            $iSort,
            $this->oPage->getFirstItem(),
            $this->oPage->getNbItemsPerPage(),
            $this->iProfileId,
            $iType
        );

        if (empty($aSearch)) {
            $this->sTitle = t("Your search didn't match any of your messages.");
            $this->notFound();
        } else {
            $this->sTitle = t('Messages - Search Results');
            $this->view->page_title = $this->sTitle;
            $this->view->h2_title = $this->sTitle;
            $this->view->h3_title = nt('%n% message found!', '%n% messages found!', $this->iTotalMails);
            $this->view->msgs = $aSearch;
        }

        $this->manualTplInclude('msglist.inc.tpl');
        $this->output();
    }

    public function setTrash()
    {
        if (!$this->isSingleActionTokenValid('settrash')) {
            Header::redirect(
                Uri::get('mail', 'main', 'inbox'),
                Form::errorTokenMsg(),
                Design::ERROR_TYPE
            );
        }

        $iId = $this->httpRequest->post('id', Type::INTEGER);

        $this->bStatus = $this->oMailModel->setTo(
            $this->iProfileId,
            $iId,
            MailModel::TRASH_MODE
        );

        if ($this->bStatus) {
            $this->oMailModel->setReadMsg($this->iProfileId, $iId);
            $this->sMsg = t('Message has been moved to the trash.');
        } else {
            $this->sMsg = t("Your message doesn't exist in your inbox.");
        }

        Header::redirect(
            Uri::get('mail', 'main', 'inbox'),
            $this->sMsg, $this->getStatusType()
        );
    }

    public function setTrashAll()
    {
        $aActions = $this->httpRequest->post('action');
        $bActionsEligible = $this->areActionsEligible($aActions);

        if (!(new Token())->check('mail_action')) {
            $this->sMsg = Form::errorTokenMsg();
        } else {
            if ($bActionsEligible) {
                foreach ($aActions as $iId) {
                    $iId = (int)$iId;

                    if ($this->oMailModel->setTo(
                        $this->iProfileId,
                        $iId,
                        MailModel::TRASH_MODE
                    )) {
                        $this->oMailModel->setReadMsg($this->iProfileId, $iId);
                    }
                }
                $this->sMsg = t('Your message(s) has/have been moved to the trash.');
            }
        }

        Header::redirect(
            Uri::get('mail', 'main', 'inbox'),
            $this->sMsg
        );
    }

    public function setRestore()
    {
        if (!$this->isSingleActionTokenValid('setrestore')) {
            Header::redirect(
                Uri::get('mail', 'main', 'trash'),
                Form::errorTokenMsg(),
                Design::ERROR_TYPE
            );
        }

        $this->bStatus = $this->oMailModel->setTo(
            $this->iProfileId,
            $this->httpRequest->post('id', Type::INTEGER),
            MailModel::RESTORE_MODE
        );

        if ($this->bStatus) {
            $this->sMsg = t('Your message has been restored and is now back to your inbox.');
        } else {
            $this->sMsg = t("Your message doesn't exist in the trash.");
        }

        Header::redirect(
            Uri::get('mail', 'main', 'trash'),
            $this->sMsg, $this->getStatusType()
        );
    }

    public function setRestoreAll()
    {
        $aActions = $this->httpRequest->post('action');
        $bActionsEligible = $this->areActionsEligible($aActions);

        if (!(new Token())->check('mail_action')) {
            $this->sMsg = Form::errorTokenMsg();
        } else {
            if ($bActionsEligible) {
                foreach ($aActions as $iId) {
                    $iId = (int)$iId;
                    $this->oMailModel->setTo(
                        $this->iProfileId,
                        $iId,
                        MailModel::RESTORE_MODE
                    );
                }
                $this->sMsg = t('Your message(s) has/have been restored and is/are back in your inbox.');
            }
        }

        Header::redirect(
            Uri::get('mail', 'main', 'trash'),
            $this->sMsg
        );
    }

    public function setDelete()
    {
        if (!$this->isSingleActionTokenValid('setdelete')) {
            $sUrl = $this->bAdminLogged ? Uri::get('mail', 'admin', 'msglist') : $this->httpRequest->previousPage();
            Header::redirect($sUrl, Form::errorTokenMsg(), Design::ERROR_TYPE);
        }

        $iId = $this->httpRequest->post('id', Type::INTEGER);

        if ($this->bAdminLogged) {
            $this->bStatus = $this->oMailModel->adminDeleteMsg($iId);
        } else {
            $this->bStatus = $this->oMailModel->setTo(
                $this->iProfileId,
                $iId,
                MailModel::DELETE_MODE
            );

            if ($this->bStatus) {
                $this->oMailModel->setReadMsg($this->iProfileId, $iId);
            }
        }

        if ($this->bStatus) {
            $this->sMsg = t('Your message has been successfully removed.');
        } else {
            $this->sMsg = t("Your message doesn't exist anymore.");
        }

        $sUrl = $this->bAdminLogged ? Uri::get('mail', 'admin', 'msglist') : $this->httpRequest->previousPage();
        Header::redirect($sUrl, $this->sMsg, $this->getStatusType());
    }

    public function setDeleteAll()
    {
        $aActions = $this->httpRequest->post('action');
        $bActionsEligible = $this->areActionsEligible($aActions);

        if (!(new Token())->check('mail_action')) {
            $this->sMsg = Form::errorTokenMsg();
        } else {
            if ($bActionsEligible) {
                foreach ($aActions as $iId) {
                    $iId = (int)$iId;

                    if ($this->bAdminLogged) {
                        $this->oMailModel->adminDeleteMsg($iId);
                    } else {
                        if ($this->oMailModel->setTo(
                            $this->iProfileId,
                            $iId,
                            MailModel::DELETE_MODE
                        )) {
                            $this->oMailModel->setReadMsg($this->iProfileId, $iId);
                        }
                    }
                }
                $this->sMsg = t('Your message(s) has/have been successfully removed.');
            }
        }

        $sUrl = $this->bAdminLogged ? Uri::get('mail', 'admin', 'msglist') : $this->httpRequest->previousPage();
        Header::redirect($sUrl, $this->sMsg);
    }

    private function isSingleActionTokenValid(string $sAction): bool
    {
        $sActionToken = Token::getNameFromUrl(Uri::get('mail', 'main', $sAction));
        $oToken = new Token();

        return $oToken->check($sActionToken) || $oToken->check('mail_action');
    }

    /**
     * Set a Not Found Error Message.
     *
     * @return void
     */
    private function notFound()
    {
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->view->error = t("Sorry, we weren't able to find the page you requested.") . '<br />' .
            t('Please <a href="%0%">research with different keywords</a>.',
                Uri::get('mail', 'main', 'search')
            );
    }

    /**
     * Add stylesheets and JavaScript for Mail and Form.
     *
     * @return void
     */
    private function addAssetFiles()
    {
        $this->design->addCss(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_CSS,
            'mail.css'
        );

        $this->design->addJs(
            PH7_DOT,
            PH7_STATIC . PH7_JS . 'form.js,' . PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_JS . 'mail.js'
        );
    }

    /**
     * Get the status type.
     *
     * @return string 'success' or 'error'
     */
    private function getStatusType()
    {
        return $this->bStatus ? Design::SUCCESS_TYPE : Design::ERROR_TYPE;
    }

    private function setRead(\stdClass $oMsg): void
    {
        if ($oMsg->status === MailModel::UNREAD_STATUS) {
            $this->oMailModel->setReadMsg($this->iProfileId, (int)$oMsg->messageId);
        }
    }
}
