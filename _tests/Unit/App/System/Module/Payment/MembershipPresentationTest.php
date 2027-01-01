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
use PHPUnit\Framework\Attributes\DataProvider;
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
        $aCheckout = [
            'config' => $oConfig,
            'membership' => (object)['name' => 'Gold <Plus>', 'price' => '10.00', 'groupId' => 5, 'expirationDays' => '30'],
            'payment_gateways' => ['paypal' => true, 'stripe' => false, '2co' => false],
            'is_purchasable_membership' => true,
            'total_price' => '12.00',
            'paypal_checkout_reference' => str_repeat('a', 40),
            'url_tpl_mod_img' => ''
        ];
        $sHtml = $this->render('pay', $aCheckout);
        self::assertStringContainsString('Gold &lt;Plus&gt;', $sHtml);
        self::assertStringContainsString('One-time payment for 30 days', $sHtml);
        self::assertStringContainsString('$12.00', $sHtml);
        self::assertStringContainsString('including 20% VAT', $sHtml);
        self::assertStringContainsString('www.sandbox.paypal.com', $sHtml);
        self::assertStringNotContainsString('Unused time', $sHtml);

        $oNow = new DateTimeImmutable('2028-01-30 14:15:00');
        $aCheckout['checkout_dates'] = MembershipCalendar::checkoutDates(
            new DateTimeImmutable('2028-03-05 14:15:00'), $oNow, 30, ['textual_date_format' => 'M d, Y <\l\o\c\a\l>']
        );
        $sReview = $this->render('pay', $aCheckout);
        self::assertStringContainsString('Mar 05, 2028 &lt;local&gt;', $sReview);
        self::assertStringContainsString('end earlier on Feb 29, 2028 &lt;local&gt;', $sReview);
        self::assertStringContainsString('payment/main/info', $sReview);
        self::assertStringContainsString('$12.00', $sReview);
        self::assertStringContainsString('Unused time does not carry over.', $sReview);
        self::assertStringContainsString('www.sandbox.paypal.com', $sReview);
        self::assertLessThan(strpos($sReview, 'www.sandbox.paypal.com'), strpos($sReview, 'Unused time'));

        $aCheckout['checkout_dates'] = MembershipCalendar::checkoutDates(
            new DateTimeImmutable('2028-02-03'), $oNow, 30, ['textual_date_format' => 'M d, Y']
        );
        $sReview = $this->render('pay', $aCheckout);
        self::assertStringContainsString('would end on Feb 29, 2028.', $sReview);
        self::assertStringNotContainsString('earlier', $sReview);

        $aCheckout['membership']->expirationDays = '0';
        $aCheckout['checkout_dates'] = MembershipCalendar::checkoutDates(
            new DateTimeImmutable('2028-02-03'), $oNow, 0, ['textual_date_format' => 'M d, Y']
        );
        $sReview = $this->render('pay', $aCheckout);
        self::assertStringContainsString('One-time payment with no expiry', $sReview);
        self::assertStringContainsString('Your new plan starts when we confirm payment.', $sReview);
        self::assertStringNotContainsString('would end', $sReview);
    }

    public function testCheckoutComparesOnlyActiveTermsAndDistinguishesTimesOnTheSameDay(): void
    {
        $oNow = new DateTimeImmutable('2028-02-24 14:15:00');
        $oExpiry = new DateTimeImmutable('2028-02-29 16:15:00');
        $aFormats = ['textual_date_format' => 'Y-m-d', 'time_format' => 'g:i A'];
        self::assertNull(MembershipCalendar::checkoutDates(null, $oNow, 5, $aFormats));
        self::assertNull(MembershipCalendar::checkoutDates($oNow, $oNow, 5, $aFormats));
        $aEqual = MembershipCalendar::checkoutDates($oNow->modify('+5 days'), $oNow, 5, $aFormats);
        self::assertFalse($aEqual['shorter']);
        self::assertSame($aEqual['current'], $aEqual['proposed']);
        self::assertSame([
            'current' => '2028-02-29 4:15 PM',
            'proposed' => '2028-02-29 2:15 PM',
            'shorter' => true
        ], MembershipCalendar::checkoutDates($oExpiry, $oNow, 5, $aFormats));
        self::assertSame([
            'current' => '2028-02-29',
            'proposed' => null,
            'shorter' => false
        ], MembershipCalendar::checkoutDates($oExpiry, $oNow, 0, $aFormats));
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

    public function testExpiryUsesTheCurrentTermEvenWhenItSpansLeapDay(): void
    {
        $oExpiry = MembershipCalendar::expiryDate('2028-01-30 14:15:00', 30);
        self::assertSame('2028-02-29 14:15:00', $oExpiry?->format('Y-m-d H:i:s'));
        self::assertNull(MembershipCalendar::expiryDate('2028-01-30 14:15:00', 0));
        self::assertNull(MembershipCalendar::expiryDate(null, 30));
        self::assertNull(MembershipCalendar::expiryDate('', 30));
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
            'launch_signup_help' => 'Activate <test>',
            'is_mail_enabled' => true, 'launch_message_help' => '', 'str' => new Str(),
            'is_payment_enabled' => false
        ];
        $sTemplate = 'admin123/views/base/tpl/info/launchreadiness.tpl';
        $sHtml = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Activate &lt;test&gt;', $sHtml);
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

    public function testDashboardLinksToTheSignupReportOnlyForLivePayPalWithAPaidPlan(): void
    {
        $sTemplate = 'admin123/views/base/tpl/main/revenue_readiness.inc.tpl';
        $aPlans = [(object)['enable' => 1, 'price' => '5.00']];
        $aPayPal = ['paypal' => true];
        $sReport = 'payment/admin/membershiplist/?days=30#first-week-payments';
        $aLive = RevenueReadiness::evaluate(true, $aPlans, $aPayPal, 0);
        self::assertStringContainsString($sReport, $this->renderTemplate($sTemplate, ['payment_readiness' => $aLive]));

        foreach ([
            RevenueReadiness::evaluate(true, $aPlans, $aPayPal, 1),
            RevenueReadiness::evaluate(true, $aPlans, $aPayPal),
            RevenueReadiness::evaluate(true, $aPlans, ['paypal' => false, 'other' => true], 0),
            RevenueReadiness::evaluate(true, [], $aPayPal, 0),
            RevenueReadiness::evaluate(false, $aPlans, $aPayPal, 0)
        ] as $aReadiness) {
            self::assertStringNotContainsString($sReport, $this->renderTemplate($sTemplate, ['payment_readiness' => $aReadiness]));
        }
    }

    public function testBothAdminPanelsReserveTestPurchasesForSandboxCheckout(): void
    {
        $aView = [
            'launch_checks' => [], 'launch_signup_url' => '', 'is_mail_enabled' => true, 'launch_message_help' => '',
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
            'is_mail_enabled' => true, 'is_payment_enabled' => true, 'launch_message_help' => ''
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

    public function testFirstMessageHintStaysWithTheManualMailCheck(): void
    {
        $sTemplate = 'admin123/views/base/tpl/info/launchreadiness.tpl';
        $aView = [
            'launch_checks' => [], 'launch_signup_url' => '', 'str' => new Str(),
            'is_mail_enabled' => true, 'is_payment_enabled' => false,
            'launch_message_help' => 'Starting plan <test>'
        ];
        $sHtml = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Starting plan &lt;test&gt;', $sHtml);
        self::assertStringContainsString('aria-describedby="launch-manual-help launch-message-help"', $sHtml);
        self::assertStringNotContainsString('payment/admin/', $sHtml);

        $aView['is_mail_enabled'] = false;
        self::assertStringNotContainsString('launch-message-help', $this->renderTemplate($sTemplate, $aView));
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

    public function testFirstWeekReportDistinguishesMissingSignupsFromNoPayments(): void
    {
        $sTemplate = 'payment/views/base/tpl/admin/membershiplist.tpl';
        $aView = $this->signupReport();

        $sEmpty = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('?days=30#checkout-activity', $sEmpty);
        self::assertSame(1, substr_count($sEmpty, 'aria-current="page"'));
        self::assertSame(2, substr_count($sEmpty, 'No signups on file.'));
        self::assertStringContainsString(PH7_ADMIN_MOD . '/info/launchreadiness', $sEmpty);
        self::assertStringNotContainsString('0.0%', $sEmpty);

        $aView['signup_weeks'][0]->signups = 5;
        $sSingle = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Week starting 2026-01-08', $sSingle);
        self::assertStringContainsString('0 of 5 new accounts paid through PayPal', $sSingle);
        self::assertStringContainsString('0.0%', $sSingle);
        self::assertStringContainsString('Week starting 2026-01-15', $sSingle);
        self::assertSame(1, substr_count($sSingle, 'No signups on file.'));
        self::assertStringContainsString('Check the public signup link', $sSingle);
        self::assertStringNotContainsString('To reach the earlier rate', $sSingle);
        self::assertStringNotContainsString('Test checkout', $sSingle);

        $aView['signup_weeks'][0]->signups = 0;
        $aView['signup_weeks'][1]->signups = 5;
        $sLaterOnly = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Only one week had signups.', $sLaterOnly);
        self::assertStringNotContainsString('Check the public signup link', $sLaterOnly);
        self::assertStringNotContainsString('Test checkout', $sLaterOnly);

        $aView['checkout_available'] = false;
        self::assertStringNotContainsString('first-week-payments', $this->renderTemplate($sTemplate, $aView));
    }

    public static function signupComparisons(): iterable
    {
        yield 'more buyers but a lower rate' => [30, 50, 35, 70, 'at least 42 of 70 to pay', true];
        yield 'round up a partial member' => [2, 3, 6, 10, 'at least 7 of 10 to pay', true];
        yield 'scale counts before dividing' => [7, 100, 6, 100, 'at least 7 of 100 to pay', true];
        yield 'no payments in either week' => [0, 50, 0, 40, 'No one paid in either group', true];
        yield 'smaller group with a higher rate' => [30, 50, 25, 40, 'Fewer members signed up', false];
        yield 'same rate with more signups' => [30, 50, 42, 70, '42 of 70 new accounts', false];
        yield 'first paying member' => [0, 8, 1, 8, '1 of 8 new accounts', false];
    }

    #[DataProvider('signupComparisons')]
    public function testSignupReportSuggestsWhenToCheckCheckout(
        int $iEarlierPayers,
        int $iEarlierSignups,
        int $iLaterPayers,
        int $iLaterSignups,
        string $sExpected,
        bool $bCheckCheckout
    ): void {
        $aView = $this->signupReport([
            (object)['week_start' => '2026-01-08', 'payers' => $iEarlierPayers, 'signups' => $iEarlierSignups],
            (object)['week_start' => '2026-01-15', 'payers' => $iLaterPayers, 'signups' => $iLaterSignups]
        ]);
        $sHtml = $this->renderTemplate('payment/views/base/tpl/admin/membershiplist.tpl', $aView);
        self::assertStringContainsString($sExpected, $sHtml);
        self::assertSame($bCheckCheckout, str_contains($sHtml, 'Test checkout in sandbox mode'));
    }

    public function testAccessChecklistIsOptionalAndAppearsOnceAcrossActiveCurrencies(): void
    {
        $sTemplate = 'payment/views/base/tpl/admin/membershiplist.tpl';
        $sLink = 'href="https://ph7builder.com/tools/operator-review/#access" target="_blank" rel="noopener noreferrer"';
        $aView = $this->signupReport();
        self::assertStringNotContainsString($sLink, $this->renderTemplate($sTemplate, $aView));

        foreach (['USD', 'EUR'] as $sCurrency) {
            $aView['checkout_activity'][] = (object)[
                'currency' => $sCurrency, 'gross' => '0.00', 'attempts' => 1, 'pending' => 1,
                'confirmed' => 0, 'payers' => 0, 'returning_payers' => 0
            ];
        }
        $sHtml = $this->renderTemplate($sTemplate, $aView);
        self::assertSame(1, substr_count($sHtml, $sLink));
        self::assertStringContainsString('Pending includes visits that never reached PayPal.', $sHtml);
        self::assertStringContainsString('Use totals only.', $sHtml);

        $aView['checkout_available'] = false;
        self::assertStringNotContainsString($sLink, $this->renderTemplate($sTemplate, $aView));
    }

    public function testMonthlyComparisonShowsThePaymentSubsetWithoutClaimingARenewal(): void
    {
        $sTemplate = 'payment/views/base/tpl/admin/membershiplist.tpl';
        $aView = [
            'memberships' => [],
            'config' => (object)['values' => ['module.setting' => ['currency_code' => 'USD']]],
            'checkout_days' => null,
            'checkout_available' => true,
            'checkout_months' => ['earlier' => '2025-12', 'later' => '2026-01', 'rows' => []]
        ];

        $sEmpty = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('?period=months#checkout-activity', $sEmpty);
        self::assertSame(1, substr_count($sEmpty, 'aria-current="page"'));
        self::assertStringContainsString('No confirmed payments on file for either month.', $sEmpty);
        self::assertStringNotContainsString('first-week-payments', $sEmpty);
        self::assertStringNotContainsString('started in the last', $sEmpty);

        $aView['checkout_months']['rows'] = [(object)[
            'currency' => 'A&B',
            'earlier_gross' => '41.05',
            'later_gross' => '75.00',
            'earlier_payers' => 2,
            'later_payers' => 3,
            'earlier_first_payers' => 2,
            'later_first_payers' => 0,
            'both_payers' => 1,
            'repeat_gross' => '19.90'
        ]];
        $sMonth = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('A&amp;B', $sMonth);
        self::assertStringContainsString('2025-12 and 2026-01', $sMonth);
        self::assertStringContainsString('Gross: 41.05', $sMonth);
        self::assertStringContainsString('First-time payers: 2', $sMonth);
        self::assertStringContainsString('First-time payers: 0', $sMonth);
        self::assertStringContainsString('Gross: 75.00', $sMonth);
        self::assertStringContainsString('1 of 2 members who paid in 2025-12 paid again in 2026-01.', $sMonth);
        self::assertStringContainsString('They paid 19.90 of the second month’s 75.00 total.', $sMonth);
        self::assertStringContainsString('href="#membership-plans"', $sMonth);

        $aView['checkout_months']['rows'][0]->earlier_first_payers = 0;
        $aView['checkout_months']['rows'][0]->earlier_payers = 0;
        $aView['checkout_months']['rows'][0]->earlier_gross = 0;
        $aView['checkout_months']['rows'][0]->both_payers = 0;
        $aView['checkout_months']['rows'][0]->repeat_gross = 0;
        $sLaterOnly = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Nobody paid in this currency in the earlier month.', $sLaterOnly);
        self::assertStringNotContainsString('0 of 0', $sLaterOnly);

        $aView['checkout_available'] = false;
        $sMissing = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Checkout history is unavailable', $sMissing);
        self::assertStringNotContainsString('Gross: 75.00', $sMissing);
    }

    public function testExpiriesDistinguishZeroMatchesFromMissingCheckoutHistory(): void
    {
        $sTemplate = 'payment/views/base/tpl/admin/membershiplist.tpl';
        $aView = $this->signupReport();
        $aView['upcoming_expiries'] = [(object)['groupId' => 6, 'name' => 'Gold', 'total' => 2, 'matched' => 0]];
        $sPlans = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('With a matching live PayPal payment: 0', $sPlans);

        $aView['checkout_available'] = false;
        unset($aView['upcoming_expiries'][0]->matched);
        $sUnavailable = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Gold: <strong>2</strong>', $sUnavailable);
        self::assertStringNotContainsString('With a matching live PayPal payment', $sUnavailable);
    }

    public function testExpiringAccountsAreShownOnlyForTheSelectedPlan(): void
    {
        $sTemplate = 'payment/views/base/tpl/admin/membershiplist.tpl';
        $aView = $this->signupReport();
        $aView['upcoming_expiries'] = [(object)['groupId' => 6, 'name' => 'Gold <Plus>', 'total' => 2, 'matched' => 1]];
        $sSummary = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('?expiry_plan=6#expiry-review', $sSummary);
        self::assertStringNotContainsString('id="expiry-review"', $sSummary);

        $aView['expiry_plan'] = $aView['upcoming_expiries'][0];
        $aView['expiring_members'] = [
            (object)['profileId' => 51, 'username' => 'Case <One>', 'ends_at' => '2028-02-29 08:15:00', 'matched' => 1],
            (object)['profileId' => 52, 'username' => 'second', 'ends_at' => '2028-03-01 09:30:00', 'matched' => 0]
        ];
        $aView['total_pages'] = $aView['current_page'] = 1;
        $sReview = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('id="expiry-review"', $sReview);
        self::assertStringContainsString('Case &lt;One&gt;', $sReview);
        self::assertStringContainsString('Review accounts for Gold &lt;Plus&gt;', $sReview);
        self::assertStringContainsString('Expiring accounts on Gold &lt;Plus&gt;', $sReview);
        self::assertStringNotContainsString('Gold <Plus>', $sReview);
        self::assertStringContainsString('2028-02-29 08:15:00', $sReview);
        self::assertStringContainsString('Matching live PayPal payment', $sReview);
        self::assertStringContainsString('No matching live PayPal payment', $sReview);

        $aView['checkout_available'] = false;
        unset($aView['expiring_members'][0]->matched, $aView['expiring_members'][1]->matched);
        $sMissing = $this->renderTemplate($sTemplate, $aView);
        self::assertStringContainsString('Case &lt;One&gt;', $sMissing);
        self::assertStringNotContainsString('No matching live PayPal payment', $sMissing);
        self::assertStringNotContainsString('Matching live PayPal payment', $sMissing);
    }

    private function signupReport(?array $aWeeks = null): array
    {
        $aWeeks ??= [
            (object)['week_start' => '2026-01-08', 'payers' => 0, 'signups' => 0],
            (object)['week_start' => '2026-01-15', 'payers' => 0, 'signups' => 0]
        ];

        return [
            'memberships' => [],
            'config' => (object)['values' => ['module.setting' => ['currency_code' => 'USD']]],
            'checkout_days' => 30,
            'checkout_available' => true,
            'checkout_activity' => [],
            'signup_weeks' => $aWeeks
        ];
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
