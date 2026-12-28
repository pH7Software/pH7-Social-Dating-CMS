<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

/** Reuse the dashboard snapshot. The report uses existing totals and runs locally. */
final class OwnerReview
{
    public const THRESHOLDS = ['1', '5', '10', '25', 'off'];

    private function __construct()
    {
    }

    /**
     * @param array<int,array<string,mixed>> $aWeeks
     * @param array<string,bool|int|string>|null $aPayments
     * @return array<string,int|string>
     */
    public static function findings(
        int $iThreshold,
        array $aWeeks,
        ?array $aPayments,
        bool $bEmail,
        string $sJobs
    ): array {
        $aFindings = [];
        if ($bEmail) {
            $aFindings['email'] = t('Email setup needs review. Send a test confirmation before relying on account activation.');
        }
        if ($sJobs !== '') {
            $aFindings['jobs'] = t('Check the last completed run for %0%. A missed job can delay reminders.', $sJobs);
        }

        if ($aPayments === null) {
            $aFindings['billing'] = t('Payment settings could not be read. Check the configuration before offering upgrades.');
        } elseif ($aPayments['payment_module'] && $aPayments['paid_membership']) {
            if (!$aPayments['payment_gateway']) {
                $aFindings['billing'] = t('Paid plans are enabled but the gateway check is incomplete. Verify the provider and payment mode.');
            }
            if ($aPayments['signup_notice'] !== '') {
                $aFindings['plan'] = $aPayments['signup_notice'];
            }
        }

        $iPending = array_sum(array_column($aWeeks, 'manual'));
        if ($iThreshold > 0 && $iPending >= $iThreshold) {
            $aFindings['approvals'] = t(
                'Members awaiting your approval from the last two complete signup weeks: %0%. They need approval before they can sign in.',
                $iPending
            );
        }

        return $aFindings;
    }
}
