<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2022, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Admin / Controller
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Navigation\Page;
use PH7\Framework\Security\CSRF\Token as SecurityToken;
use PH7\Framework\Translate\Lang;
use PH7\Framework\Url\Header;

class SettingController extends Controller
{
    private const ADS_PER_PAGE = 10;

    public function index(): void
    {
        Header::redirect(
            Uri::get(PH7_ADMIN_MOD, 'setting', 'general')
        );
    }

    public function general(): void
    {
        // Add Css Style for Tabs
        $this->design->addCss(
            PH7_LAYOUT . PH7_TPL . PH7_TPL_NAME . PH7_SH . PH7_CSS,
            'tabs.css'
        );

        $this->view->page_title = $this->view->h1_title = t('General Settings');
        $this->output();
    }

    public function studio(): void
    {
        header('Cache-Control: private, no-store');
        if (!AdminCore::isRootProfileId((int)$this->session->get('admin_id'))) {
            $this->displayPageDenied();

            return;
        }
        $this->view->setCaching(false);
        $oToken = new SecurityToken();
        $sUrl = Uri::get(PH7_ADMIN_MOD, 'setting', 'studio');
        $sRevision = DesignStoreCore::revision();
        $aDraft = DesignStoreCore::read('draft');
        $aLive = DesignStoreCore::read('live');
        $aValues = $aDraft ?: ($aLive ?: DesignStudioCore::DEFAULTS);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$oToken->check('design_studio')) {
                Header::redirect($sUrl, Form::errorTokenMsg(), Design::ERROR_TYPE);

                return;
            }
            try {
                $sAction = $_POST['intent'] ?? '';
                if (!is_string($sAction) || !is_string($_POST['revision'] ?? null)) {
                    throw new \InvalidArgumentException(t('Please reload the design editor.'));
                }
                $aInput = in_array($sAction, ['publish', 'draft'], true) ? StudioEditor::input($aValues, false) : [];
                DesignStoreCore::save($sAction, $aInput, $_POST['revision']);
                $sMessage = match ($sAction) {
                    'draft' => t('Draft saved. Visitors still see the published design.'),
                    'reset' => t('Your original theme and settings are in use again.'),
                    'restore' => t('Previous design restored.'),
                    default => t('Your design is live.')
                };
                Header::redirect($sUrl, $sMessage, Design::SUCCESS_TYPE);
            } catch (\InvalidArgumentException|\RuntimeException $oException) {
                $sProblem = $oException instanceof \PDOException
                    ? t('The design could not be saved. Please check your database and reload.')
                    : t('Check your design, images and revision before saving. Reload if someone else has made changes.');
                Header::redirect($sUrl, $sProblem, Design::ERROR_TYPE);
            }

            return;
        }
        $this->view->page_title = $this->view->h1_title = t('Smart Design Studio');
        $this->view->draft_design = $aValues;
        $this->view->has_draft = (bool)$aDraft;
        $this->view->has_live = (bool)$aLive;
        $this->view->revision = $sRevision;
        $this->view->studio_token = $oToken->generate('design_studio');
        $this->view->sample_token = $oToken->generate('design_preview');
        $this->design->addCss(PH7_STATIC . PH7_CSS, 'studio_editor.css');
        $this->design->addJs(PH7_STATIC . PH7_JS, 'studio_editor.js');
        $this->output();
    }

    public function sample(): void
    {
        header('Cache-Control: private, no-store');
        $sToken = $_POST['preview_token'] ?? '';
        if (!AdminCore::isRootProfileId((int)$this->session->get('admin_id'))
            || $_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sToken) || $sToken === ''
            || !hash_equals((new SecurityToken())->generate('design_preview'), $sToken)
            || array_diff_key($_POST, array_flip(['preview_token', 'design', 'screen', 'remove_icon', 'remove_cover', 'device', 'lighting']))
        ) {
            $this->displayPageDenied();

            return;
        }

        $sScreen = $_POST['screen'] ?? '';
        try {
            $aPages = StudioEditor::pages();
            if (!is_string($sScreen) || !isset($aPages[$sScreen])) {
                throw new \InvalidArgumentException('Unknown preview.');
            }
            // Inherit only saved media here. The palette must come from the in-progress form.
            $aDesign = StudioEditor::input(DesignStoreCore::read('draft') ?: DesignStudioCore::live(), true);
        } catch (\InvalidArgumentException) {
            http_response_code(422);

            return;
        }

        $this->view->setCaching(false);
        $sTemplate = $aDesign['theme'] === 'current' ? DbConfig::getSetting('defaultTemplate') : $aDesign['theme'];
        if (!in_array($sTemplate, DesignStudioCore::THEMES, true)) {
            http_response_code(422);

            return;
        }
        // Simulating a dark device must not change the installed app's manifest defaults.
        $aApp = SysMod::isEnabled('pwa') ? DesignStudioCore::appColours($aDesign) : [];
        if ($aDesign['mode'] === 'system' && in_array($_POST['lighting'] ?? '', ['light', 'dark'], true)) {
            $aDesign['mode'] = $_POST['lighting'];
        }
        $this->view->sample_css = DesignStudioCore::css($aDesign);
        $this->view->button_version = DesignStudioCore::colourVersion();
        $this->view->studio_version = DesignStudioCore::stylesheetVersion();
        $this->view->sample_path = PH7_PATH_SYS_MOD . 'user/views/base/';
        $this->view->is_mobile = ($_POST['device'] ?? '') === '390';
        $this->view->studio_sample = true;
        $this->view->home_design = $aDesign;
        $this->view->is_bg_video = false;
        $this->view->is_bg_photo = false;
        $this->view->is_payment_enabled = isset($aPages['payment']);
        $this->view->is_guest_homepage = $sScreen === 'home';
        $this->view->users = [];
        $this->view->is_photo_required = (bool)DbConfig::getSetting('requireRegistrationAvatar');
        $this->view->signup_heading = escape(DbConfig::getLanguageSetting('signupHeading'));
        $this->view->user_ref = false;
        $this->view->show_guest_theme = (bool)DbConfig::getSetting('splashPage');
        $this->view->sample_name = t('Example member');
        $this->view->headline = escape(DbConfig::getMetaMain(PH7_LANG_NAME)->headline);
        $this->view->setHtmlCompress(false);
        $this->view->is_admin_auth = $this->view->is_aff_auth = $this->view->is_user_auth = false;
        $this->view->is_users_block = $this->view->is_newsletter_enabled = false;
        $aScores = [];
        $aButtons = DesignStudioCore::siteButtonTokens();
        foreach (['light', 'dark'] as $sMode) {
            $aPalette = $aButtons + DesignPaletteCore::tokens($aDesign, $sMode === 'dark');
            $aScores[$sMode] = array_intersect_key($aPalette, array_flip([
                'primary', 'on-primary', 'primary-dark', 'link', 'surface', 'text', 'focus', 'border', 'bg',
                'link-hover', 'text-muted', 'disabled', 'success', 'warning', 'error'
            ]));
        }
        if ($aApp) {
            $aScores['app'] = $aApp;
        }
        header('X-Studio-Palette: ' . json_encode($aScores));
        $this->view->studio = $aDesign;
        $this->view->studio_classes = DesignStudioCore::bodyClass($aDesign);
        $this->view->h1_title = $aPages[$sScreen];
        $this->view->screen = $sScreen;
        $this->view->members_heading = escape(DbConfig::getLanguageSetting('membersHeading'));
        $this->view->site_name = htmlspecialchars($aDesign['name'] ?: DbConfig::getSetting('siteName'), ENT_QUOTES, 'UTF-8');
        $this->view->slogan = htmlspecialchars($aDesign['tagline'] ?: DbConfig::getMetaMain(PH7_LANG_NAME)->slogan, ENT_QUOTES, 'UTF-8');
        $this->view->promo_heading = escape(DbConfig::getLanguageSetting('promoHeading')) ?: t('Meet people who share your interests');
        $this->view->promo_text = t('Discover your community.');
        $this->view->sample_theme = PH7_PATH_TPL . $sTemplate . PH7_DS;
        $this->view->theme_path = PH7_LAYOUT . PH7_TPL . $sTemplate . PH7_SH . PH7_CSS;
        StudioEditor::examples($this->view, $sScreen);
        $this->view->display('setting/sample.tpl');
    }

    public function resetColor(): void
    {
        if ((new SecurityToken)->checkUrl()) {
            $this->resetColorFields();

            $sMsg = t('Colors are successfully reset!');
            $sMsgType = Design::SUCCESS_TYPE;
        } else {
            $sMsg = Form::errorTokenMsg();
            $sMsgType = Design::ERROR_TYPE;
        }

        Header::redirect(
            Uri::get(PH7_ADMIN_MOD, 'setting', 'general') . '#p=design',
            $sMsg,
            $sMsgType
        );
    }

    public function ads(): void
    {
        $oPage = new Page;
        $sTable = AdsCore::getTable();
        $iTotalAds = (new AdsCoreModel)->total($sTable);

        $this->view->total_pages = $oPage->getTotalPages($iTotalAds, self::ADS_PER_PAGE);
        $this->view->current_page = $oPage->getCurrentPage();
        unset($oPage, $sTable);

        // Add JS file for the ads form
        $this->design->addJs(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_JS,
            'common.js'
        );

        $this->view->page_title = $this->view->h1_title = t('Banner Settings');
        $this->view->h4_title = nt('%n% Banner', '%n% Banners', $iTotalAds);
        $this->output();
    }

    public function addAds(): void
    {
        $this->view->page_title = $this->view->h1_title = t('Add a New Banner');
        $this->output();
    }

    public function analyticsApi(): void
    {
        $this->view->page_title = $this->view->h1_title = t('Analytics API Code');
        $this->output();
    }

    public function style(): void
    {
        $this->view->page_title = $this->view->h1_title = t('Style Code Injection');
        $this->output();
    }

    public function script(): void
    {
        $this->view->page_title = $this->view->h1_title = t('JavaScript Code Injection');
        $this->output();
    }

    public function metaMain(): void
    {
        // divShow.js for the Language Menu List
        $this->design->addJs(PH7_STATIC . PH7_JS, 'divShow.js');

        $this->view->page_title = $this->view->h1_title = t('Meta Tags - Settings');

        if ($this->langNameFromUrlDoesNotExist()) {
            Header::redirect(
                Uri::get(
                    PH7_ADMIN_MOD,
                    'setting',
                    'metamain',
                    PH7_LANG_NAME,
                    false
                )
            );
        }

        $this->output();
    }

    private function resetColorFields(): void
    {
        $aColorFields = [
            'backgroundColor',
            'textColor',
            'heading1Color',
            'heading2Color',
            'heading3Color',
            'linkColor',
            'footerLinkColor',
            'linkHoverColor',
            'buttonColor',
            'buttonTextColor',
            'buttonHoverColor'
        ];

        foreach ($aColorFields as $sFieldName) {
            DbConfig::setSetting('', $sFieldName);
        }

        DbConfig::clearCache();
    }

    /**
     * Check if the locale language name (eg "en_US") specified in the URL path exists in pH7Builder.
     */
    private function langNameFromUrlDoesNotExist(): bool
    {
        $aLangs = $this->file->getDirList(PH7_PATH_APP_LANG);

        return !in_array(
            substr($this->httpRequest->currentUrl(), -Lang::LANG_FOLDER_LENGTH),
            $aLangs,
            true
        );
    }
}
