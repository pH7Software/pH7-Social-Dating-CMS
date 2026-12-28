<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin\Inc\Classes;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/OwnerReview.php';

use PH7\OwnerReview;
use PHPUnit\Framework\TestCase;

final class OwnerReviewTest extends TestCase
{
    public function testTheThresholdCountsOnlyManualReviewsInBothCompletedWeeks(): void
    {
        $aWeeks = [['manual' => 3, 'email' => 19], ['manual' => 2, 'sms' => 2]];
        $aFindings = OwnerReview::findings(5, $aWeeks, ['payment_module' => false], false, '');
        self::assertSame(['approvals'], array_keys($aFindings));
        self::assertStringContainsString('5', $aFindings['approvals']);
        self::assertSame([], OwnerReview::findings(10, $aWeeks, ['payment_module' => false], false, ''));
    }

    public function testPausingApprovalRemindersPreservesEmailAndBillingWarnings(): void
    {
        $aFindings = OwnerReview::findings(0, [['manual' => 12]], null, true, 'mail');
        self::assertSame(['email', 'jobs', 'billing'], array_keys($aFindings));
        self::assertStringContainsString('mail', $aFindings['jobs']);
    }

    public function testFreeCommunitiesDoNotGetPaidPlanReminders(): void
    {
        $aBilling = ['payment_module' => true, 'paid_membership' => false, 'payment_gateway' => false, 'signup_notice' => ''];
        self::assertSame([], OwnerReview::findings(1, [], $aBilling, false, ''));

        $aBilling['paid_membership'] = true;
        $aBilling['signup_notice'] = 'Review <plan>';
        self::assertSame(['billing', 'plan'], array_keys(OwnerReview::findings(1, [], $aBilling, false, '')));
        $aBilling['payment_gateway'] = true;
        self::assertSame(['plan' => 'Review <plan>'], OwnerReview::findings(1, [], $aBilling, false, ''));
    }
}
