<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2026, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Page / Controller
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Layout\Html\Meta;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Model\Design as DesignModel;
use PH7\Framework\Mvc\Request\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Url\Header;

class MainController extends Controller
{
    private const HTML_CACHE_ENABLED = false;
    private const STATIC_CACHE_LIFETIME = 604800; // A week

    private const DATE_FORMAT_LEGAL_PAGE = 'M d, Y';

    private string $sTitle;

    public function __construct()
    {
        parent::__construct();

        // Enable caching to all template pages of this module
        $this->enableStaticTplCache();

        // Global variables for all template pages of this module
        $this->view->admin_email = DbConfig::getSetting('adminEmail');
        $this->view->website_creation_date = $this->dateTime->get(StatisticCoreModel::getDateOfCreation())->date(self::DATE_FORMAT_LEGAL_PAGE);
    }

    public function index()
    {
        $this->view->page_title = t('Online Dating Sie for Single!');
        $this->view->meta_description = t('Meet new people and have meetings near you with %site_name%, the new online dating free site  new generation with webcam chat!');
        $this->view->meta_keywords = t('dating, free dating, online dating, people, meeting, romance, woman, man, dating site, flirt, chat, chat room, webcam, video chat, %site_name%');
        $this->view->h1_title = t('Free Online Dating with %site_name%!');
        $this->view->h2_title = t('Innovative Online Dating Platform');

        $this->output();
    }

    public function about()
    {
        $this->sTitle = t('About this website %site_name%');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = $this->sTitle;
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function faq()
    {
        $this->design->addCss(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_CSS,
            'faq.css'
        );

        // divShow.js for the display/hide questions
        $this->design->addJs(PH7_STATIC . PH7_JS, 'divShow.js');

        $this->view->page_title = t('FAQ');
        $this->sTitle = t('Frequently asked questions of %site_name%');
        $this->view->meta_description = $this->sTitle;
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function terms(): void
    {
        // SEO - Google shouldn't waste time indexing TOS page
        $this->view->header = Meta::NOINDEX;

        $this->sTitle = t('Terms and Conditions of Use');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Terms and Conditions of Use, Terms of Use - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function affiliateTerms(): void
    {
        $this->view->header = Meta::NOINDEX;

        $this->sTitle = t('Affiliate Terms and Conditions of Use');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Affiliate Terms and Conditions of Use, Terms of Use - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function privacy(): void
    {
        $this->view->header = Meta::NOINDEX;

        $this->view->setCaching(false);

        if ($this->httpRequest->getMethod() === Http::METHOD_POST && $this->httpRequest->postExists('analytics_choice')) {
            $oConsent = (new DesignModel)->analyticsConsent();
            $bSaved = $oConsent->save(
                $this->httpRequest->post('analytics_choice'),
                $this->httpRequest->post('security_token')
            );
            Header::redirect(
                Uri::get('page', 'main', 'privacy') . '#cookie-settings',
                $bSaved ? t('Cookie preference saved.') : t('Refresh the page and try saving your cookie preference again.'),
                $bSaved ? Design::SUCCESS_TYPE : Design::ERROR_TYPE
            );
        }

        $this->sTitle = t('Privacy Policy');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Privacy Policy - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function legalNotice(): void
    {
        $this->view->header = Meta::NOINDEX;

        // Disable cache since it uses dynamic adminEmail. Otherwise, it won't be updated if done from admin panel
        $this->view->setCaching(false);

        $this->sTitle = t('Legal Notice');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Legal Notice - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function helpUs(): void
    {
        $this->sTitle = t('Help Us');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Help US - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function shareSite(): void
    {
        $this->sTitle = t('Share this site with others!');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('Do you like %site_name% and want it even more popular, then share this site on your website, blog, discussion forum, etc...');
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function job(): void
    {
        $this->sTitle = t('Jobs - Careers @ %site_name%');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = $this->sTitle;
        $this->view->h1_title = t('Careers, Jobs and Internships at %site_name%');

        $this->output();
    }

    public function link(): void
    {
        $this->sTitle = t('Links / Partners of %site_name%');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = $this->sTitle;
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function aiPolicy(): void
    {
        // SEO: Set noindex,follow for transparency (page is not indexed but links are followed)
        $this->view->header = Meta::NOINDEX;

        $this->sTitle = t('AI Policy');
        $this->view->page_title = $this->sTitle;
        $this->view->meta_description = t('AI Policy - %site_name%');
        $this->view->h1_title = $this->sTitle;

        $this->view->terms_url = Uri::get('page', 'main', 'terms');
        $this->view->privacy_url = Uri::get('page', 'main', 'privacy');

        $this->output();
    }

    private function enableStaticTplCache(): void
    {
        $this->view->setCaching(self::HTML_CACHE_ENABLED);
        $this->view->setCacheExpire(self::STATIC_CACHE_LIFETIME);
    }
}
