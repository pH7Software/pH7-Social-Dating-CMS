<?php

/**
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Payment;

use DateTimeImmutable;
use PH7\Framework\Config\Config;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Registry\Registry;
use PH7\Framework\Str\Str;
use PH7\MembershipCalendar;
use PH7\RevenueReadiness;
use PHPUnit\Framework\TestCase;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/RevenueReadiness.php';

final class MembershipPresentationTest extends TestCase
{
    protected function setUp(): void
    {
        // Keep template rendering independent of the router's on-disk cache.
        class_alias(MembershipUriStub::class, Uri::class);
        $oRegistry = Registry::getInstance();
        $oRegistry->lang = [];
        $oRegistry->path_module_inc = PH7_PATH_SYS_MOD . 'payment/inc/';
        $oRegistry->site_name = 'Private Community';
    }

    public function testMembershipPageExplainsRenewalBeforeSelectingAPlan(): void
    {
        $sHtml = $this->render('index', []);
        self::assertStringContainsString('It will not renew automatically.', $sHtml);
        self::assertStringContainsString('payment/main/membership', $sHtml);
    }

    public function testCheckoutConfirmsTheSelectedPlanAndOneTimeTotalBeforePayPal(): void
    {
        $oConfig = Config::getInstance();
        $oConfig->values['module.setting'] = [
            'currency_sign' => '$', 'currency_code' => 'USD', 'vat_rate' => 20,
            'sandbox.enabled' => 1, 'paypal.email' => 'merchant@example.com'
        ];
        $sHtml = $this->render('pay', [
            'config' => $oConfig,
            'membership' => (object)['name' => 'Gold <Plus>', 'price' => '10.00', 'groupId' => 5, 'expirationDays' => '30'],
            'payment_gateways' => ['paypal' => true, 'stripe' => false, '2co' => false],
            'is_purchasable_membership' => true,
            'total_price' => '12.00',
            'paypal_checkout_reference' => str_repeat('a', 40),
            'url_tpl_mod_img' => ''
        ]);
        self::assertStringContainsString('Gold &lt;Plus&gt;', $sHtml);
        self::assertStringContainsString('One-time payment for 30 days', $sHtml);
        self::assertStringContainsString('$12.00', $sHtml);
        self::assertStringContainsString('including 20% VAT', $sHtml);
        self::assertStringContainsString('www.sandbox.paypal.com', $sHtml);
    }

    public function testPlansShowOneTimePricesForEachDuration(): void
    {
        $aPlans = [];
        foreach (['0', '1', '30'] as $sDays) {
            $aPlans[] = (object)[
                'groupId' => 5, 'isPurchasable' => true, 'totalPrice' => '12.00',
                'name' => 'Gold', 'description' => '', 'expirationDays' => $sDays
            ];
        }

        $aMembershipVariables = [
            'memberships' => $aPlans,
            'config' => (object)['values' => ['module.setting' => ['currency_sign' => '$', 'vat_rate' => 20]]],
            'is_user_auth' => false
        ];
        $sHtml = $this->render('membership', $aMembershipVariables);
        self::assertSame(3, substr_count($sHtml, '$12.00'));
        self::assertSame(3, substr_count($sHtml, 'including 20% VAT'));
        self::assertStringContainsString('One-time payment for 1 day', $sHtml);
        self::assertStringContainsString('One-time payment for 30 days', $sHtml);
        self::assertStringContainsString('One-time payment with no expiry', $sHtml);
        self::assertSame(3, substr_count($sHtml, 'user/signup/step1'));
        self::assertStringNotContainsString('payment/main/pay', $sHtml);

        $aMembershipVariables['is_user_auth'] = true;
        $sHtml = $this->render('membership', $aMembershipVariables);
        self::assertSame(3, substr_count($sHtml, 'payment/main/pay/5'));
        self::assertStringNotContainsString('user/signup/step1', $sHtml);
    }

    public function testExpiryDownloadUsesTheDisplayedDayWithoutIdentifyingTheSiteOrPlan(): void
    {
        $oNow = new DateTimeImmutable('2028-02-28 14:00:00+13:00');
        $oExpiry = new DateTimeImmutable('2028-02-29 00:15:00+13:00');
        $sHtml = $this->render('info', [
            'membershipName' => 'Gold <Plus>',
            'expirationDate' => $oExpiry->format('Y-m-d'),
            'expiry_calendar' => MembershipCalendar::expiryEvent($oExpiry, $oNow)
        ]);
        self::assertStringContainsString('Gold &lt;Plus&gt;', $sHtml);
        self::assertSame(1, preg_match('~href="data:text/calendar;charset=utf-8;base64,([^"]+)"~', $sHtml, $aMatch));
        $sEvent = base64_decode($aMatch[1], true);
        self::assertIsString($sEvent);
        self::assertStringContainsString("DTSTAMP:20280228T010000Z\r\n", $sEvent);
        self::assertStringContainsString("DTSTART;VALUE=DATE:20280229\r\n", $sEvent);
        self::assertStringContainsString("CLASS:PRIVATE\r\n", $sEvent);
        self::assertStringContainsString("SUMMARY:Membership expires\r\n", $sEvent);
        self::assertStringNotContainsString('Private Community', $sEvent);
        self::assertStringNotContainsString('Gold', $sEvent);
    }

    public function testPastOrMissingExpiryHasNoDownload(): void
    {
        $oNow = new DateTimeImmutable();
        self::assertNull(MembershipCalendar::expiryEvent($oNow, $oNow));
        self::assertNull(MembershipCalendar::expiryEvent($oNow->modify('-1 day'), $oNow));
        self::assertStringNotContainsString('download=', $this->render('info', [
            'membershipName' => 'Gold', 'expirationDate' => 'Never', 'expiry_calendar' => null
        ]));
    }

    public function testTranslatedEventTitleStaysOnePropertyAndFoldsOnUtf8Boundaries(): void
    {
        $sTitle = str_repeat('é', 50);
        Registry::getInstance()->lang = ['Membership expires' => $sTitle . ",;\r\nURL:example"];
        $oNow = new DateTimeImmutable();
        $sEvent = MembershipCalendar::expiryEvent($oNow->modify('+1 day'), $oNow);
        self::assertIsString($sEvent);
        self::assertTrue(mb_check_encoding($sEvent, 'UTF-8'));
        self::assertLessThanOrEqual(75, max(array_map('strlen', explode("\r\n", $sEvent))));
        self::assertStringContainsString('SUMMARY:' . $sTitle . '\\,\\;\\nURL:example', str_replace("\r\n ", '', $sEvent));
    }

    public function testLaunchChecklistShowsOnlyTheNextRelevantPaymentStep(): void
    {
        $aView = [
            'launch_checks' => [], 'launch_signup_url' => 'https://example.test/signup',
            'is_mail_enabled' => true, 'str' => new Str(),
            'is_payment_enabled' => false
        ];
        $sTemplate = 'admin123/views/base/tpl/info/launchreadiness.tpl';
        $sHtml = $this->renderTemplate($sTemplate, $aView);
        self::assertStringNotContainsString('payment/admin/', $sHtml);
        self::assertStringContainsString('data-launch-readiness="admin123/main/index/', $sHtml);

        $sPanel = 'admin123/views/base/tpl/main/revenue_readiness.inc.tpl';
        $aView['payment_readiness'] = RevenueReadiness::check(false);
        $sHtml = $this->renderTemplate($sPanel, $aView);
        self::assertStringContainsString('Enable the payment module', $sHtml);
        self::assertStringNotContainsString('payment/admin/', $sHtml);

        $aView['is_payment_enabled'] = true;
        $aView['payment_readiness'] = RevenueReadiness::evaluate(true, [], []);
        self::assertStringContainsString('enable a plan', $this->renderTemplate($sTemplate, $aView));
        $aPlans = [(object)['enable' => 1, 'price' => '5.00']];
        $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, []);
        self::assertStringContainsString('configure a payment gateway', $this->renderTemplate($sTemplate, $aView));
    }

    public function testBothAdminPanelsReserveTestPurchasesForSandboxCheckout(): void
    {
        $aView = [
            'launch_checks' => [], 'launch_signup_url' => '', 'is_mail_enabled' => true,
            'str' => new Str(), 'is_payment_enabled' => true
        ];
        $aPlans = [(object)['enable' => 1, 'price' => '5.00']];
        foreach (['info/launchreadiness.tpl', 'main/revenue_readiness.inc.tpl'] as $sFile) {
            $sTemplate = 'admin123/views/base/tpl/' . $sFile;
            $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, ['paypal' => true], 1);
            $sHtml = $this->renderTemplate($sTemplate, $aView);
            if ($sFile === 'main/revenue_readiness.inc.tpl') {
                self::assertStringContainsString('3 of 3 payment settings', $sHtml);
                self::assertStringContainsString('aria-valuenow="100"', $sHtml);
            }
            self::assertStringContainsString('Test a purchase with a sandbox account', $sHtml);
            self::assertStringNotContainsString('Live mode is on', $sHtml);

            $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, ['paypal' => true], 0);
            $sHtml = $this->renderTemplate($sTemplate, $aView);
            self::assertStringContainsString('Live mode is on', $sHtml);
            self::assertStringNotContainsString('Test a purchase', $sHtml);

            $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, ['paypal' => true]);
            $sHtml = $this->renderTemplate($sTemplate, $aView);
            self::assertStringContainsString('Check the payment mode', $sHtml);
            self::assertStringNotContainsString('Test a purchase', $sHtml);

            $aView['payment_readiness'] = null;
            self::assertStringContainsString('could not be checked', $this->renderTemplate($sTemplate, $aView));
        }
    }

    public function testBothAdminViewsIdentifyThePaidPlanAssignedAtSignup(): void
    {
        $aPlans = [(object)['groupId' => 4, 'name' => 'Gold <Plus>', 'enable' => 1, 'price' => '12.00']];
        $aView = [
            'launch_checks' => [], 'launch_signup_url' => '', 'str' => new Str(),
            'is_mail_enabled' => true, 'is_payment_enabled' => true
        ];

        foreach (['info/launchreadiness.tpl', 'main/revenue_readiness.inc.tpl'] as $sFile) {
            $sTemplate = 'admin123/views/base/tpl/' . $sFile;
            $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, ['paypal' => true], 1, 4);
            $sHtml = $this->renderTemplate($sTemplate, $aView);
            self::assertStringContainsString('Gold &lt;Plus&gt;', $sHtml);
            self::assertStringContainsString('before checkout', $sHtml);
            self::assertStringContainsString('admin123/setting/general/#p=registration', $sHtml);
            self::assertStringNotContainsString('Gold <Plus>', $sHtml);

            $aView['payment_readiness'] = RevenueReadiness::evaluate(true, $aPlans, ['paypal' => true], 1, 3);
            self::assertStringNotContainsString('before checkout', $this->renderTemplate($sTemplate, $aView));
        }
    }

    public function testLaunchChecklistHidesSignupLinkDuringMaintenance(): void
    {
        $sHtml = $this->renderTemplate('admin123/views/base/tpl/info/launchreadiness.tpl', [
            'launch_checks' => [], 'launch_signup_url' => '', 'str' => new Str(),
            'is_mail_enabled' => false, 'is_payment_enabled' => false
        ]);

        self::assertStringContainsString('Public signup is unavailable while maintenance mode is on.', $sHtml);
        self::assertStringNotContainsString('id="launch-signup-url"', $sHtml);
    }

    private function render(string $sView, array $aVariables): string
    {
        return $this->renderTemplate('payment/views/base/tpl/main/' . $sView . '.tpl', $aVariables);
    }

    private function renderTemplate(string $sPath, array $aVariables): string
    {
        $oSyntax = new Curly();
        $oSyntax->setCode(file_get_contents(PH7_PATH_SYS_MOD . $sPath));
        $oSyntax->parse();
        $design = new Design();
        extract($aVariables, EXTR_SKIP);
        ob_start();
        try {
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());

            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}

final class MembershipUriStub
{
    public static function get(string $sModule, string $sController, string $sAction, mixed $mVars = null): string
    {
        return implode('/', [$sModule, $sController, $sAction, $mVars]);
    }
}
