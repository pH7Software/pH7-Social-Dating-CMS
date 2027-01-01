<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Cli\Health\HealthReport;
use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\Version;
use PH7\Framework\Url\Header;

class InfoController extends Controller
{
    private string $sTitle;

    public function index(): void
    {
        Header::redirect(
            Uri::get(
                PH7_ADMIN_MOD,
                'info',
                'software'
            )
        );
    }

    public function language(): void
    {
        $this->sTitle = t('PHP Information');
        $this->view->page_title = $this->sTitle;
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function launchReadiness(): void
    {
        $this->view->page_title = $this->view->h1_title = t('Launch readiness');

        $oReport = new HealthReport(PH7_PATH_ROOT, sProtectedRoot: PH7_PATH_PROTECTED, oTranslate: \t(...));
        $aChecks = $oReport->collect(bRequireCompletedCron: true);
        $aStatusOrder = ['fail' => 0, 'warning' => 1, 'pass' => 2];
        usort(
            $aChecks,
            static fn (array $aFirst, array $aSecond): int => $aStatusOrder[$aFirst['status']] <=> $aStatusOrder[$aSecond['status']]
        );
        $this->view->launch_checks = $aChecks;
        $this->view->launch_signup_url = DbConfig::getSetting('siteStatus') === DbConfig::MAINTENANCE_SITE
            ? ''
            : Uri::get('user', 'signup', 'step1');
        $iActivationType = (int)DbConfig::getSetting('userActivationType');
        $this->view->launch_signup_help = LaunchReadiness::signupHelp(
            $iActivationType,
            $iActivationType === RegistrationCore::SMS_ACTIVATION && SysMod::isEnabled('sms-verification')
        );
        $bMailEnabled = SysMod::isEnabled('mail');
        $this->view->is_mail_enabled = $bMailEnabled;
        if ($bMailEnabled) {
            $iGroupId = (int)DbConfig::getSetting('defaultMembershipGroupId');
            $this->view->launch_message_help = LaunchReadiness::messageHelp(
                $iGroupId > 0 ? (new UserCoreModel())->getMemberships($iGroupId) : false
            );
        }

        $this->view->is_payment_enabled = SysMod::isEnabled('payment');
        $this->view->payment_readiness = RevenueReadiness::check((bool)$this->view->is_payment_enabled);

        $this->design->addJs(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_JS,
            'launch-readiness.js'
        );
        $this->output();
    }

    public function software(): void
    {
        $this->design->addCss(PH7_STATIC . PH7_CSS, 'owner_tools.css');
        $this->sTitle = t('%software_name% Information');
        $this->view->page_title = $this->sTitle;
        $this->view->h1_title = $this->sTitle;
        $this->view->release_date = $this->dateTime->get(Version::KERNEL_RELEASE_DATE)->date();

        $this->output();
    }
}
