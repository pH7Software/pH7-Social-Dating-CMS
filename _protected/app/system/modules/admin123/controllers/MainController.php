<?php

/**
 * @title          Main Controller
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Cli\Health\HealthReport;
use PH7\Framework\Config\Config;
use PH7\Framework\Core\Kernel;
use PH7\Framework\Date\Various as VDate;
use PH7\Framework\Layout\Html\Meta;
use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\Version;
use PH7\Framework\Url\Header;

class MainController extends Controller
{
    private const DURATION_SITE_CONSIDERED_NEW = '8 days';
    private const SOFTWARE_BLOG_URL = 'https://ph7builder.com/blog/';
    private const QUICK_START_DOC_URL = 'https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/docs/QUICK_START.md';
    private const LAUNCH_CHECKLIST_DOC_URL = 'https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/docs/LAUNCH_CHECKLIST.md';

    public function index(): void
    {
        $this->view->page_title = t('Admin Panel');
        $this->view->h1_title = t('Admin Dashboard');
        $this->view->h2_title = t('Hi <em>%0%</em>! Welcome back to your site! 🤗', $this->session->get('admin_first_name'));
        $this->view->h3_title = t('How are you doing today? 🔆');

        $this->view->is_news_feed = (bool)DbConfig::getSetting('isSoftwareNewsFeed');
        $this->view->software_blog_url = self::SOFTWARE_BLOG_URL;
        $iSiteCreationDate = VDate::getTime(StatisticCoreModel::getDateOfCreation());
        $this->view->show_get_started_section = $this->isWebsiteNew($iSiteCreationDate);
        $this->addLaunchReadiness();
        $this->view->show_marketplace_discovery = MarketplaceDiscovery::isEligible($iSiteCreationDate, time());
        $this->view->marketplace_discovery_key = PH7_URL_ROOT . ':' . $iSiteCreationDate;
        if ($this->view->show_marketplace_discovery) {
            $this->design->addJs(
                PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_JS,
                'marketplace-discovery.js'
            );
        }
        $this->view->is_payment_enabled = SysMod::isEnabled('payment');
        $this->view->is_profile_faker_enabled = SysMod::isEnabled('profile-faker');
        $this->view->launch_needs_attention = HealthReport::hasFailures(
            (new HealthReport(PH7_PATH_ROOT))->collectQuickChecks()
        );
        $this->addRevenueReadiness();
        $this->checkUpdates();
        $this->addStats();

        $this->output();
    }

    public function stat(): void
    {
        $this->view->page_title = t('Statistics');
        $this->view->h1_title = t('Site statistics');

        $this->addStats();

        $this->output();
    }

    public function login(): void
    {
        // Prohibit the referencing in search engines of the admin panel
        $this->view->header = Meta::NOINDEX;

        $this->view->page_title = t('Sign in to Admin Panel');
        $this->view->h1_title = t('Admin Panel - Login');
        $this->output();
    }

    public function logout(): void
    {
        (new Admin())->logout($this->session);

        Header::redirect(
            Uri::get(PH7_ADMIN_MOD, 'main', 'login'),
            t('You are successfully logged out.')
        );
    }

    protected function addStats(): void
    {
        $this->addCssFile();

        $oZone = new \DateTimeZone(Config::getInstance()->values['language.application']['timezone']);
        $oNow = new \DateTimeImmutable('now', $oZone);
        $oReport = new SiteStatisticsModel($oNow);
        $this->view->report_time = $oNow->format('Y-m-d H:i:s e');
        $aAccounts = $oReport->accounts();
        $aGroups = [];
        foreach (['joined' => t('Registrations'), 'active' => t('Latest activity')] as $sMetric => $sTitle) {
            $aRows = [];
            foreach ([
                DbTableName::MEMBER => t('Members'),
                DbTableName::AFFILIATE => t('Affiliates'),
                DbTableName::ADMIN => t('Administrators')
            ] as $sTable => $sRole) {
                foreach ([
                    'all' => $sRole,
                    GenderTypeUserCore::FEMALE => t('Women'),
                    GenderTypeUserCore::MALE => t('Men'),
                    GenderTypeUserCore::COUPLE => t('Couples')
                ] as $sGender => $sLabel) {
                    if (isset($aAccounts[$sMetric][$sTable][$sGender])) {
                        $aRows[] = [
                            'label' => $sGender === 'all' ? $sRole : t('%0% · %1%', $sRole, $sLabel),
                            'summary' => $sGender === 'all',
                            'counts' => $aAccounts[$sMetric][$sTable][$sGender],
                        ];
                    }
                }
            }
            $aGroups[] = ['title' => $sTitle, 'rows' => $aRows];
        }

        $aContent = $oReport->content();
        $aRows = [];
        foreach ([
            DbTableName::BLOG => t('Blogs'), DbTableName::NOTE => t('Approved notes'),
            DbTableName::MESSAGE => t('Private Messages'), DbTableName::COMMENT_PROFILE => t('Profile Comments'),
            DbTableName::COMMENT_PICTURE => t('Photo Comments'), DbTableName::COMMENT_VIDEO => t('Video Comments'),
            DbTableName::COMMENT_BLOG => t('Blog Comments'), DbTableName::COMMENT_NOTE => t('Note Comments')
        ] as $sTable => $sLabel) {
            $aRows[] = ['label' => $sLabel, 'summary' => false, 'counts' => $aContent[$sTable]];
        }
        $aGroups[] = ['title' => t('Community activity'), 'rows' => $aRows];
        $this->view->report_groups = $aGroups;

        $aDays = $oReport->dailyRegistrations();
        $this->view->registration_peak = max(1, ...array_column($aDays, 'all'));
        $aDaily = [];
        foreach ($aDays as $sDate => $aCounts) {
            $aDaily[] = ['date' => $sDate] + $aCounts;
        }
        $this->view->daily_registrations = array_reverse($aDaily);
    }

    protected function checkUpdates(): void
    {
        if (Version::isUpdateEligible()) {
            $aLatestVerInfo = Version::getLatestInfo();
            $sLatestVer = t('%0%, build %1%', $aLatestVerInfo['version'], $aLatestVerInfo['build']);

            $sMsg = '<h3>' . t('🍰 A <a href="%0%" target="_blank" rel="noopener">New Release</a> 🎁 just for YOU! 😍', Kernel::SOFTWARE_RELEASE_URL) . '</h3>';
            $sMsg .= t('%software_name% <strong>%0%</strong> is available! Update it today to keep your site safe and stable.', $sLatestVer);
            $sMsg .= '<br /><br />';
            $sMsg .= t('👉 <a href="%0%" target="_blank" rel="noopener">Review the manual upgrade steps</a> 👈', PH7_URL_ROOT . 'asset/file/Upgrade');

            $this->design->setMessage($sMsg);
        }
    }

    private function isWebsiteNew(int $iSiteCreationDate): bool
    {
        return VDate::setTime('-' . self::DURATION_SITE_CONSIDERED_NEW) <= $iSiteCreationDate;
    }

    private function addLaunchReadiness(): void
    {
        $oLaunchReadiness = new LaunchReadiness(
            PH7_URL_ROOT,
            is_dir(PH7_PATH_ROOT . '_install'),
            (string)(Config::getInstance()->values['mode']['environment'] ?? ''),
            (string)DbConfig::getSetting('siteStatus'),
            (string)DbConfig::getSetting('cronSecurityHash')
        );
        $aStatuses = $oLaunchReadiness->checks();

        $this->view->launch_readiness_checks = [
            [
                'is_complete' => $aStatuses[LaunchReadiness::HTTPS],
                'label' => t('The configured site URL uses HTTPS.'),
                'action_label' => t('Configure HTTPS'),
                'action_url' => self::QUICK_START_DOC_URL . '#5-configure-the-canonical-host-https-and-web-server'
            ],
            [
                'is_complete' => $aStatuses[LaunchReadiness::INSTALLER_REMOVED],
                'label' => t('The installer directory has been removed from the server.'),
                'action_label' => t('Remove the installer directory'),
                'action_url' => self::QUICK_START_DOC_URL . '#6-lock-the-installation-down'
            ],
            [
                'is_complete' => $aStatuses[LaunchReadiness::PRODUCTION_MODE],
                'label' => t('The application uses production mode.'),
                'action_label' => t('Change environment mode'),
                'action_url' => Uri::get(PH7_ADMIN_MOD, 'tool', 'envmode')
            ],
            [
                'is_complete' => $aStatuses[LaunchReadiness::SITE_ONLINE],
                'label' => t('The site is online instead of in maintenance mode.'),
                'action_label' => t('Review site status'),
                'action_url' => Uri::get(PH7_ADMIN_MOD, 'setting', 'general') . '#p=general'
            ],
            [
                'is_complete' => $aStatuses[LaunchReadiness::CRON_SECRET],
                'label' => t('A non-default cron secret is configured.'),
                'action_label' => t('Configure automation'),
                'action_url' => Uri::get(PH7_ADMIN_MOD, 'setting', 'general') . '#p=automation'
            ]
        ];
        $this->view->launch_readiness_completed = $oLaunchReadiness->completedCount();
        $this->view->launch_readiness_total = $oLaunchReadiness->totalCount();
        $this->view->launch_checklist_url = self::LAUNCH_CHECKLIST_DOC_URL;
    }

    private function addRevenueReadiness(): void
    {
        $bPaymentModuleEnabled = (bool)$this->view->is_payment_enabled;
        $aMemberships = [];
        $aGatewayAvailability = [];

        if ($bPaymentModuleEnabled) {
            try {
                $mMemberships = (new PaymentModel())->getMemberships();
                $aMemberships = is_array($mMemberships)
                    ? $mMemberships
                    : ($mMemberships instanceof \stdClass ? [$mMemberships] : []);
                $mPaymentConfig = parse_ini_file(
                    PH7_PATH_SYS_MOD . 'payment/' . PH7_CONFIG . PH7_CONFIG_FILE,
                    true,
                    INI_SCANNER_TYPED
                );
                $aPaymentSettings = is_array($mPaymentConfig)
                    ? ($mPaymentConfig['module.setting'] ?? [])
                    : [];
                $aGatewayAvailability = PaymentGatewayConfig::getAvailability($aPaymentSettings);
            } catch (\Throwable) {
                // Keep the dashboard available and show payment setup as incomplete.
            }
        }

        $aReadiness = RevenueReadiness::evaluate(
            $bPaymentModuleEnabled,
            $aMemberships,
            $aGatewayAvailability
        );
        $this->view->revenue_payment_module_ready = $aReadiness['payment_module'];
        $this->view->revenue_paid_membership_ready = $aReadiness['paid_membership'];
        $this->view->revenue_payment_gateway_ready = $aReadiness['payment_gateway'];
        $this->view->revenue_ready_count = $aReadiness['ready_count'];
        $this->view->revenue_total_count = $aReadiness['total_count'];
        $this->view->revenue_readiness_percentage = $aReadiness['percentage'];
    }

    /**
     * Adding the common CSS for the statistic chart.
     */
    private function addCssFile(): void
    {
        $this->design->addCss(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_CSS,
            'general.css'
        );
    }
}
