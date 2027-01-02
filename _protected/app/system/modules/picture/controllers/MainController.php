<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2020, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Datatype\Type;
use PH7\Framework\Analytics\Statistic;
use PH7\Framework\Http\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Navigation\Page;
use PH7\Framework\Security\Ban\Ban;
use PH7\Framework\Security\CSRF\Token;
use PH7\Framework\Url\Header;
use PH7\JustHttp\StatusCode;

class MainController extends Controller
{
    use ImageTaggable;

    public const ALBUMS_PER_PAGE = 16;
    public const PHOTOS_PER_PAGE = 10;

    /** @var PictureModel */
    private $oPictureModel;

    /** @var Page */
    private $oPage;

    /** @var string */
    private $sUsername;

    /** @var bool|int */
    private $iProfileId;

    /** @var string */
    private $sTitle;

    /** @var int */
    private $iTotalPictures;

    public function __construct()
    {
        parent::__construct();

        $this->oPictureModel = new PictureModel();
        $this->oPage = new Page();

        $this->sUsername = $this->httpRequest->get('username');

        $this->view->member_id = $this->session->get('member_id');
        $this->iProfileId = (new UserCoreModel())->getId(null, $this->sUsername);

        // Predefined meta_keywords tags
        $this->view->meta_keywords = t('picture,photo,pictures,photos,album,albums,photo album,picture album,gallery,picture dating');
    }

    public function index()
    {
        // Header::redirect(Uri::get('picture','main','albums'));
        $this->albums();
    }

    public function addAlbum()
    {
        $this->view->page_title = $this->view->h2_title = t('Add a new Album');
        $this->output();
    }

    public function addPhoto()
    {
        $this->view->page_title = $this->view->h2_title = t('Add some Photos');
        $this->output();
    }

    public function editAlbum()
    {
        $this->view->page_title = $this->view->h2_title = t('Edit Album');
        $this->output();
    }

    public function editPhoto()
    {
        $this->view->page_title = $this->view->h2_title = t('Edit Photo');
        $this->output();
    }

    public function albums()
    {
        $bIsProfileAlbumList = $this->httpRequest->getExists('username');
        if ($bIsProfileAlbumList && $this->iProfileId < 1) {
            $this->notFound();
            $this->output();

            return;
        }

        $iProfileId = $bIsProfileAlbumList ? $this->iProfileId : null;
        $iViewerId = $this->getCurrentViewerId();
        $bIsAdmin = AdminCore::auth();
        $bCanBypassProfilePrivacy = PrivacyCore::canBypassProfilePrivacy($bIsAdmin);
        if ($iProfileId && !$this->canViewerAccessCurrentProfile($iViewerId, $bCanBypassProfilePrivacy)) {
            $this->denyPrivateProfile();

            return;
        }

        $this->view->total_pages = $this->oPage->getTotalPages(
            $this->oPictureModel->totalAlbums($iProfileId, $iViewerId, $bCanBypassProfilePrivacy),
            self::ALBUMS_PER_PAGE
        );
        $this->view->current_page = $this->oPage->getCurrentPage();
        $oAlbums = $this->oPictureModel->album(
            $iProfileId,
            null,
            '1',
            $this->oPage->getFirstItem(),
            $this->oPage->getNbItemsPerPage(),
            SearchCoreModel::CREATED,
            $iViewerId,
            $bCanBypassProfilePrivacy
        );

        $this->view->is_add_album_btn_shown = $this->httpRequest->get('show_add_album_btn', 'bool');

        if (empty($oAlbums)) {
            $this->sTitle = t('Oops! 😵 Nothing here for the moment.');
            $this->notFound(false); // Because the Ajax blocks profile, we cannot put HTTP error code 404, so the attribute is FALSE
        } else {
            // We can include HTML tags in the title since the template will erase them before displaying
            $this->sTitle = !empty($iProfileId) ? t("The %0%'s photo album", $this->design->getProfileLink($this->sUsername, false)) : t('Photo Gallery Community');
            $this->view->page_title = $this->view->h2_title = $this->sTitle;
            $this->view->meta_description = t("%0%'s Albums | Photo Albums of the Dating Social Community - %site_name%", $this->sUsername);

            $this->view->albums = $oAlbums;
        }

        if (empty($iProfileId)) {
            $this->manualTplInclude('index.tpl');
        }

        $this->output();
    }

    public function album()
    {
        $iViewerId = $this->getCurrentViewerId();
        $bIsAdmin = AdminCore::auth();
        $bCanBypassProfilePrivacy = PrivacyCore::canBypassProfilePrivacy($bIsAdmin);
        $iAlbumId = $this->httpRequest->get('album_id', Type::INTEGER);
        if (!$this->canViewerAccessCurrentProfile($iViewerId, $bCanBypassProfilePrivacy)) {
            $this->denyPrivateProfile();

            return;
        }
        if (!$this->oPictureModel->isAlbumApproved($this->iProfileId, $iAlbumId) && !$bIsAdmin) {
            $this->notFound();
            $this->output();

            return;
        }

        $this->view->total_pages = $this->oPage->getTotalPages(
            $this->oPictureModel->totalPhotos($this->iProfileId),
            self::ALBUMS_PER_PAGE
        );
        $this->view->current_page = $this->oPage->getCurrentPage();
        $oAlbum = $this->oPictureModel->photo(
            $this->iProfileId,
            $iAlbumId,
            null,
            1,
            $this->oPage->getFirstItem(),
            $this->oPage->getNbItemsPerPage()
        );

        if (empty($oAlbum)) {
            $this->sTitle = t('Album not found or still in pending approval.');
            $this->notFound();
        } else {
            $this->sTitle = t("%0%'s photo album", $this->design->getProfileLink($this->sUsername, false));
            $this->view->page_title = $this->view->h2_title = $this->sTitle; // We can include HTML tags in the title since the template will erase them before displaying
            $this->view->meta_description = t("Browse %0%'s Photos | Photo Album Social Community - %site_name%", $this->sUsername);
            $this->view->album = $oAlbum;

            /*
             * @internal FYI, we don't call `Statistic::setView()`, because it needs a foreach loop,
             * and it is unnecessary to do both, that's why it is located in the album.tpl view instead.
             */
        }

        $this->output();
    }

    public function photo()
    {
        $iViewerId = $this->getCurrentViewerId();
        $bIsAdmin = AdminCore::auth();
        $bCanBypassProfilePrivacy = PrivacyCore::canBypassProfilePrivacy($bIsAdmin);
        if (!$this->canViewerAccessCurrentProfile($iViewerId, $bCanBypassProfilePrivacy)) {
            $this->denyPrivateProfile();

            return;
        }
        $iAlbumId = $this->httpRequest->get('album_id', Type::INTEGER);
        if (!$this->oPictureModel->isAlbumApproved($this->iProfileId, $iAlbumId) && !$bIsAdmin) {
            $this->notFound();
            $this->output();

            return;
        }

        $oPicture = $this->oPictureModel->photo(
            $this->iProfileId,
            $iAlbumId,
            $this->httpRequest->get('picture_id', Type::INTEGER),
            1,
            0,
            1
        );

        if (empty($oPicture)) {
            $this->sTitle = t('Photo not found or still in pending approval.');
            $this->notFound();
        } else {
            $this->sTitle = t("%0%'s photo", $this->design->getProfileLink($this->sUsername, false));

            $sTitle = Ban::filterWord($oPicture->title, false);
            $this->view->page_title = t("%0%'s photo, %1%", $oPicture->firstName, $sTitle);
            $this->view->meta_description = t("%0%'s photo, %1%, %2%", $oPicture->firstName, $sTitle, substr(Ban::filterWord($oPicture->description, false), 0, 100));
            $this->view->meta_keywords = t('picture,photo,pictures,photos,album,albums,photo album,picture album,gallery,%0%,%1%,%2%', str_replace(' ', ',', $sTitle), $oPicture->firstName, $oPicture->username);
            $this->view->h1_title = $this->sTitle;
            $this->view->picture = $oPicture;
            $this->imageToSocialMetaTags($oPicture);

            Statistic::setView($oPicture->pictureId, DbTableName::PICTURE);
        }

        $this->output();
    }

    public function media(): never
    {
        $iViewerId = $this->getCurrentViewerId();
        $bIsAdmin = AdminCore::auth();
        $bCanBypassProfilePrivacy = PrivacyCore::canBypassProfilePrivacy($bIsAdmin);
        if (!$this->canViewerAccessCurrentProfile($iViewerId, $bCanBypassProfilePrivacy)) {
            Http::setHeadersByCode(StatusCode::FORBIDDEN);
            exit;
        }

        $iAlbumId = (int)$this->httpRequest->get('album_id', Type::INTEGER);
        $sFilename = $this->httpRequest->get('filename', Type::STRING);
        if (
            $iAlbumId < 1
            || !is_string($sFilename)
            || !$this->oPictureModel->isApprovedMediaAsset(
                $this->iProfileId,
                $iAlbumId,
                $sFilename,
                ProtectedMediaCore::getPictureSourceFileName($sFilename),
                $bIsAdmin
            )
        ) {
            Http::setHeadersByCode(StatusCode::NOT_FOUND);
            exit;
        }

        $sPath = ProtectedMediaCore::getFilePath('picture', $this->sUsername, $iAlbumId, $sFilename);
        if ($sPath === false) {
            Http::setHeadersByCode(StatusCode::NOT_FOUND);
            exit;
        }

        ProtectedMediaCore::serve($sPath);
    }

    public function deletePhoto()
    {
        if (!(new Token())->check($this->getActionTokenName('deletephoto'))) {
            Header::redirect(
                Uri::get('picture', 'main', 'albums'),
                Form::errorTokenMsg()
            );
        }

        $iPictureId = $this->httpRequest->post('picture_id', Type::INTEGER);
        $iAlbumId = $this->httpRequest->post('album_id', Type::INTEGER);
        $iProfileId = (int)$this->session->get('member_id');
        $sPictureLink = $this->oPictureModel->getOwnedPhotoFile(
            $iPictureId,
            $iAlbumId,
            $iProfileId
        );

        if ($sPictureLink === false) {
            Header::redirect(
                Uri::get('picture', 'main', 'albums'),
                t('The photo could not be removed.')
            );
        }

        CommentCoreModel::deleteRecipient($iPictureId, 'picture');

        $this->oPictureModel->deletePhoto(
            $iProfileId,
            $iAlbumId,
            $iPictureId
        );

        (new Picture())->deletePhoto(
            $iAlbumId,
            $this->session->get('member_username'),
            $sPictureLink
        );

        Picture::clearCache();

        Header::redirect(
            Uri::get(
                'picture',
                'main',
                'album',
                $this->session->get('member_username') . ',' . $this->httpRequest->post('album_title') . ',' . $iAlbumId
            ),
            t('Your photo has been removed.')
        );
    }

    public function deleteAlbum()
    {
        if (!(new Token())->check($this->getActionTokenName('deletealbum'))) {
            Header::redirect(
                Uri::get('picture', 'main', 'albums'),
                Form::errorTokenMsg()
            );
        }

        $iAlbumId = $this->httpRequest->post('album_id', Type::INTEGER);
        $this->oPictureModel->deletePhoto($this->session->get('member_id'), $iAlbumId);
        $this->oPictureModel->deleteAlbum($this->session->get('member_id'), $iAlbumId);
        (new Picture())->deleteAlbum(
            $iAlbumId,
            $this->session->get('member_username'),
            $this->file
        );

        Picture::clearCache();

        Header::redirect(
            Uri::get(
                'picture',
                'main',
                'albums'
            ),
            t('Your album has been removed.')
        );
    }

    public function search()
    {
        $this->view->page_title = $this->view->h2_title = t('Photo Search - Looking for a photo');
        $this->output();
    }

    public function result()
    {
        $oSearch = $this->findVisiblePictureSearchResults();

        if (empty($oSearch)) {
            $this->sTitle = t('Sorry, Your search returned no results!');
            $this->notFound();
        } else {
            $this->sTitle = t('Dating Social Picture - Your search returned');
            $this->view->page_title = $this->sTitle;
            $this->view->h3_title = nt('%n% photo found!', '%n% photos found!', $this->iTotalPictures);
            $this->view->meta_description = t('Search - %site_name% is a Dating Social Photo Community!');
            $this->view->meta_keywords = t('search,picture,photo, photo gallery,dating,social network,community,music,movie,news,picture sharing');
            $this->view->h2_title = $this->sTitle;
            $this->view->album = $oSearch;
        }

        $this->manualTplInclude('album.tpl');
        $this->output();
    }

    protected function imageToSocialMetaTags(\stdClass $oPicture): void
    {
        $sFilename = str_replace('original', '600', $oPicture->file);
        $this->view->image_social_meta_tag = Uri::get(
            'picture',
            'main',
            'media',
            "$oPicture->username,$oPicture->albumId,$sFilename"
        );
    }

    private function getCurrentViewerId(): int
    {
        return UserCore::auth() ? (int)$this->session->get('member_id') : 0;
    }

    private function findVisiblePictureSearchResults(): array
    {
        $sLooking = $this->httpRequest->get('looking', Type::STRING);
        $sOrderBy = $this->httpRequest->get('order');
        $iSort = $this->httpRequest->get('sort');
        $iViewerId = $this->getCurrentViewerId();
        $bCanBypassProfilePrivacy = PrivacyCore::canBypassProfilePrivacy(AdminCore::auth());
        $mTotalPictures = $this->oPictureModel->search(
            $sLooking,
            true,
            $sOrderBy,
            $iSort,
            null,
            null,
            MediaSearchCoreModel::APPROVED_STATUS,
            $iViewerId,
            $bCanBypassProfilePrivacy
        );
        if (!is_int($mTotalPictures)) {
            throw new \UnexpectedValueException('Picture search count must be an integer.');
        }

        $this->iTotalPictures = $mTotalPictures;
        $this->view->total_pages = $this->oPage->getTotalPages($this->iTotalPictures, self::PHOTOS_PER_PAGE);
        $this->view->current_page = $this->oPage->getCurrentPage();
        $mPictures = $this->oPictureModel->search(
            $sLooking,
            false,
            $sOrderBy,
            $iSort,
            $this->oPage->getFirstItem(),
            $this->oPage->getNbItemsPerPage(),
            MediaSearchCoreModel::APPROVED_STATUS,
            $iViewerId,
            $bCanBypassProfilePrivacy
        );
        if (!is_array($mPictures)) {
            throw new \UnexpectedValueException('Picture search results must be an array.');
        }

        return $mPictures;
    }

    private function canViewerAccessCurrentProfile(int $iViewerId, bool $bCanBypassProfilePrivacy): bool
    {
        if ($this->iProfileId < 1) {
            return false;
        }

        $oPrivacy = (new UserCoreModel())->getPrivacySetting($this->iProfileId);

        return PrivacyCore::canViewProfile(
            $oPrivacy->privacyProfile ?? null,
            $this->iProfileId,
            $iViewerId,
            $bCanBypassProfilePrivacy
        );
    }

    private function denyPrivateProfile(): void
    {
        Http::setHeadersByCode(StatusCode::FORBIDDEN);
        $this->view->page_title = t('Profile not available');
        $this->view->error = t('Whoops! "%0%" profile is not available to you.', $this->sUsername);
        $this->output();
    }

    private function getActionTokenName(string $sAction): string
    {
        return Token::getNameFromUrl(Uri::get('picture', 'main', $sAction));
    }

    /**
     * Set a Not Found Error Message with HTTP 404 Code Status.
     *
     * @param bool $b404Status For the Ajax blocks profile, we can not put HTTP error code 404, so the attribute must be set to "false". Default TRUE
     *
     * @return void
     */
    private function notFound($b404Status = true)
    {
        if ($b404Status === true) {
            Http::setHeadersByCode(StatusCode::NOT_FOUND);
        }

        $sErrMsg = '';
        if ($b404Status === true) {
            $sErrMsg = '<br />' . t('Please return to <a href="%0%">the previous page</a> or <a href="%1%">add new photos</a> in this album.', 'javascript:history.back();', Uri::get('picture', 'main', 'addphoto', $this->httpRequest->get('album_id')));
        }

        $this->view->page_title = $this->view->h2_title = $this->sTitle;
        $this->view->error = $this->sTitle . $sErrMsg;
    }
}
