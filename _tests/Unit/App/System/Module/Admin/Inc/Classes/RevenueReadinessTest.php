<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin\Inc\Classes;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/RevenueReadiness.php';

use PH7\RevenueReadiness;
use PHPUnit\Framework\TestCase;

final class RevenueReadinessTest extends TestCase
{
    public function testDisabledPaymentModuleKeepsEveryStepIncomplete(): void
    {
        $aReadiness = RevenueReadiness::evaluate(
            false,
            [(object)['enable' => 1, 'price' => '19.99']],
            ['paypal' => true]
        );

        $this->assertSame(0, $aReadiness['ready_count']);
        $this->assertSame(0, $aReadiness['percentage']);
        $this->assertFalse($aReadiness['paid_membership']);
        $this->assertFalse($aReadiness['payment_gateway']);
        $this->assertSame('', $aReadiness['mode_notice']);
    }

    public function testAdminCanCheckAPlanWithoutLoadingThePaymentController(): void
    {
        class_alias(ReadinessUserModelStub::class, 'PH7\\UserCoreModel');
        $aReadiness = RevenueReadiness::check(true);
        self::assertNotNull($aReadiness);
        self::assertTrue($aReadiness['paid_membership']);
        self::assertSame(RevenueReadiness::evaluate(false, [], []), RevenueReadiness::check(false));
    }

    public function testOnlyEnabledPositivePriceMembershipIsSellable(): void
    {
        $aReadiness = RevenueReadiness::evaluate(
            true,
            [
                ['enable' => 1, 'price' => '0.00'],
                (object)['enable' => 0, 'price' => '29.99'],
                (object)['enable' => 1, 'price' => '9.99']
            ],
            []
        );

        $this->assertTrue($aReadiness['paid_membership']);
        $this->assertSame(2, $aReadiness['ready_count']);
        $this->assertSame(67, $aReadiness['percentage']);
    }

    public function testPlanThatCheckoutCannotSellDoesNotCountAsReady(): void
    {
        $aReadiness = RevenueReadiness::evaluate(
            true,
            [
                (object)['enable' => 1, 'price' => '9.999'],
                (object)['enable' => 1, 'price' => '10 USD'],
                (object)['enable' => 0, 'price' => '19.99']
            ],
            ['paypal' => true],
            1
        );

        $this->assertFalse($aReadiness['paid_membership']);
        $this->assertSame(67, $aReadiness['percentage']);
    }

    public function testOnlyExplicitSettingsIdentifyTheCheckoutMode(): void
    {
        $aGateway = ['paypal' => true];
        $this->assertStringContainsString('Sandbox mode is on', RevenueReadiness::evaluate(true, [], $aGateway, 1)['mode_notice']);
        $this->assertStringContainsString('Live mode is on', RevenueReadiness::evaluate(true, [], $aGateway, 0)['mode_notice']);
        $this->assertStringContainsString('Check the payment mode', RevenueReadiness::evaluate(true, [], $aGateway, 'invalid')['mode_notice']);
        $aUnknown = RevenueReadiness::evaluate(true, [(object)['enable' => 1, 'price' => '10.00']], $aGateway);
        $this->assertStringContainsString('Check the payment mode', $aUnknown['mode_notice']);
        $this->assertFalse($aUnknown['payment_gateway']);
        $this->assertSame(67, $aUnknown['percentage']);
        $this->assertSame('', RevenueReadiness::evaluate(true, [], ['paypal' => false], 1)['mode_notice']);
        $this->assertSame('', RevenueReadiness::evaluate(false, [], $aGateway, 1)['mode_notice']);
    }

    public function testReadyCheckoutReportsEveryStepComplete(): void
    {
        $aReadiness = RevenueReadiness::evaluate(
            true,
            [(object)['enable' => 1, 'price' => '19.99']],
            ['paypal' => true, 'stripe' => false],
            0
        );

        $this->assertSame(3, $aReadiness['ready_count']);
        $this->assertSame(3, $aReadiness['total_count']);
        $this->assertSame(100, $aReadiness['percentage']);
    }
}

final class ReadinessUserModelStub
{
    public function getMemberships(): array
    {
        return [(object)['enable' => 1, 'price' => '10.00']];
    }
}
