<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2020, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Comment / Controller
 */

namespace PH7;

use PH7\Datatype\Type;
use PH7\Framework\Http\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Navigation\Page;
use PH7\Framework\Security\Ban\Ban;
use PH7\Framework\Security\CSRF\Token as CSRFToken;
use PH7\Framework\Url\Header;
use PH7\JustHttp\StatusCode;

class CommentController extends Controller
{
    const COMMENTS_PER_PAGE = 15;

    /** @var CommentModel */
    private $oCommentModel;

    /** @var string */
    private $sTable;

    /** @var string */
    private $sTitle;

    /** @var string */
    private $sMsg;

    /** @var null|int */
    private $iId;

    public function __construct()
    {
        parent::__construct();

        $this->oCommentModel = new CommentModel();

        $this->sTable = $this->httpRequest->get('table', Type::STRING);
        $this->view->table = $this->sTable;
        $this->iId = $this->getProfileId();

        // Predefined meta_keywords tags
        $this->view->meta_keywords = t('comment,comments,social,community,friend,social network,people,dating,post,wall,social dating');

        // Adding Css Style for the Comment Post
        $this->design->addCss(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_CSS,
            'common.css'
        );
    }

    public function index()
    {
        Header::redirect(Uri::get('error', 'http', 'index'));
    }

    public function read()
    {
        $this->requireValidTable();

        $oPage = new Page;
        $iCommentNumber = $this->oCommentModel->total($this->iId, $this->sTable);

        $this->view->total_pages = $oPage->getTotalPages(
            $iCommentNumber, self::COMMENTS_PER_PAGE
        );
        $this->view->current_page = $oPage->getCurrentPage();

        $oComment = $this->oCommentModel->read(
            $this->iId,
            '1',
            $oPage->getFirstItem(),
            $oPage->getNbItemsPerPage(),
            $this->sTable
        );
        unset($oPage);

        $this->addAjaxCommentJsFile();

        $this->sTitle = t('Read Comment');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = $this->sTitle;
        $this->view->h1_title = $this->sTitle;
        $this->view->h3_title = nt('%n% Comment', '%n% Comments', $iCommentNumber);

        if (!empty($oComment)) {
            $this->view->avatarDesign = new AvatarDesignCore(); // Avatar Design Class
            $this->view->member_id = $this->session->get('member_id');
            $this->view->csrf_token = (new CSRFToken)->generate('comment');

            $iMemberId = UserCore::auth() ? (int)$this->session->get('member_id') : 0;
            $bAdmin = AdminCore::auth();
            $aDeletableCommentIds = array_fill_keys(
                $this->oCommentModel->getDeletableCommentIds(
                    array_map(static fn ($oEntry): int => (int)$oEntry->commentId, $oComment),
                    $this->sTable,
                    $iMemberId,
                    $bAdmin
                ),
                true
            );
            foreach ($oComment as $oEntry) {
                $this->setCommentPermissions(
                    $oEntry,
                    $iMemberId,
                    $bAdmin,
                    isset($aDeletableCommentIds[(int)$oEntry->commentId])
                );
            }
            $this->view->comment = $oComment;
        } else {
            $this->notFound();
        }

        $this->output();
    }

    public function post()
    {
        $this->requireValidTable();

        $oComment = $this->oCommentModel->get($this->iId, 1, $this->sTable);

        if (!empty($oComment)) {
            $this->sTitle = t("Read the <span class='pH1'>%0%</span>'s comment", $oComment->firstName);
            $this->view->page_title = $this->sTitle;
            $this->view->meta_description = t('Read comment of %0%, %1%. %2%', $oComment->firstName, $oComment->username, substr(Ban::filterWord($oComment->comment, false), 0, 150));
            $this->view->meta_keywords = t('comment,%0%', str_replace(' ', ',', substr(Ban::filterWord($oComment->comment, false), 0, 250)));
            $this->view->h1_title = $this->sTitle;

            $this->view->avatarDesign = new AvatarDesignCore(); // Avatar Design Class
            $this->view->member_id = $this->session->get('member_id');

            $iMemberId = UserCore::auth() ? (int)$this->session->get('member_id') : 0;
            $bAdmin = AdminCore::auth();
            $this->setCommentPermissions(
                $oComment,
                $iMemberId,
                $bAdmin,
                $this->oCommentModel->canDelete((int)$oComment->commentId, $this->sTable, $iMemberId, $bAdmin)
            );
            $this->view->com = $oComment;
        } else {
            $this->notFound();
            // Modified the message error
            $this->view->error = t('No comments yet, please return to the <a href="%0%">previous page</a>.', 'javascript:history.back();');
        }
        $this->output();
    }

    public function add()
    {
        $this->requireValidTable();

        $this->view->page_title = t('Add a new comment');
        $this->output();
    }

    public function edit()
    {
        $this->requireValidTable();

        $oComment = $this->oCommentModel->get(
            $this->httpRequest->get('id', 'int'),
            '1',
            $this->sTable
        );

        if (!$this->isRequestedComment($oComment)) {
            Header::redirect(Uri::get('error', 'http', 'index', '404'));
        }

        $iMemberId = (int)$this->session->get('member_id');
        if (!CommentCore::canEdit($iMemberId, (int)$oComment->sender, AdminCore::auth())) {
            Header::redirect(Uri::get('error', 'http', 'index', '403'));
        }

        $this->view->page_title = t('Edit the comment');
        $this->output();
    }

    public function delete()
    {
        $this->requireActionToken('comment', 'comment', 'delete');

        $this->sTable = $this->httpRequest->post('table', Type::STRING);
        $this->requireValidTable();

        if ($this->oCommentModel->delete(
            $this->httpRequest->post('id', Type::INTEGER),
            $this->httpRequest->post('recipient_id', Type::INTEGER),
            $this->httpRequest->post('sender_id', Type::INTEGER),
            $this->sTable,
            (int)$this->session->get('member_id'),
            AdminCore::auth()
        )) {
            CommentCore::clearCache();
            $this->sMsg = t('The comment has been deleted!');
        } else {
            $this->sMsg = t('Whoops! The comment could not be removed!');
        }

        Header::redirect(
            Uri::get(
                'comment',
                'comment',
                'read',
                $this->sTable . ',' . $this->httpRequest->post('recipient_id')
            ),
            $this->sMsg
        );
    }

    /**
     * Comments only exist for the tables CommentCore knows. Any other value comes from a mistyped
     * or crafted URL, and would otherwise reach the model and fail with a server error.
     *
     * @return void Shows the "not found" page and exits when the table is unknown.
     */
    private function requireValidTable()
    {
        if (!CommentCore::isValidTable($this->sTable)) {
            $this->displayPageNotFound(t('Comment Not Found'));
        }
    }

    /**
     * Set a Not Found Error Message with HTTP 404 Code Status.
     *
     * @return void
     *
     * @throws Framework\File\IOException
     * @throws Framework\Http\Exception
     */
    private function notFound()
    {
        Http::setHeadersByCode(StatusCode::NOT_FOUND);

        $this->view->page_title = t('Comment Not Found');
        $this->view->error = t('No comments yet 😢 <a class="bold" href="%0%">Add one</a>!', Uri::get('comment', 'comment', 'add', $this->sTable . ',' . $this->str->escape($this->httpRequest->get('id'))));
    }

    /**
     * JavaScript file for Ajax Comment.
     *
     * @return void
     */
    private function addAjaxCommentJsFile()
    {
        $this->design->addJs(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_JS,
            'comment.js'
        );
    }

    /**
     * @return null|int
     */
    private function getProfileId()
    {
        return is_numeric($this->httpRequest->get('id')) ? $this->httpRequest->get('id') : null;
    }

    private function setCommentPermissions($oComment, int $iMemberId, bool $bAdmin, bool $bCanDelete): void
    {
        $oComment->canEdit = CommentCore::canEdit($iMemberId, (int)$oComment->sender, $bAdmin);
        $oComment->canDelete = $bCanDelete;
    }

    private function isRequestedComment($oComment): bool
    {
        return $oComment !== false
            && (int)$oComment->recipient === $this->httpRequest->get('recipient', 'int')
            && (int)$oComment->sender === $this->httpRequest->get('sender', 'int');
    }
}
