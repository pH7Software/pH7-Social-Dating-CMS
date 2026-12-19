<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

final class RevenueReadiness
{
    private const TOTAL_STEPS = 3;

    private function __construct()
    {
    }

    /**
     * @param iterable<mixed>    $mMemberships
     * @param array<string,bool> $aGatewayAvailability
     *
     * @return array{
     *     payment_module:bool,
     *     paid_membership:bool,
     *     payment_gateway:bool,
     *     ready_count:int,
     *     total_count:int,
     *     percentage:int
     * }
     */
    public static function evaluate(
        bool $bPaymentModuleEnabled,
        iterable $mMemberships,
        array $aGatewayAvailability
    ): array {
        $bPaidMembership = $bPaymentModuleEnabled && self::hasPaidMembership($mMemberships);
        $bPaymentGateway = $bPaymentModuleEnabled && in_array(true, $aGatewayAvailability, true);
        $iReadyCount = (int)$bPaymentModuleEnabled + (int)$bPaidMembership + (int)$bPaymentGateway;

        return [
            'payment_module' => $bPaymentModuleEnabled,
            'paid_membership' => $bPaidMembership,
            'payment_gateway' => $bPaymentGateway,
            'ready_count' => $iReadyCount,
            'total_count' => self::TOTAL_STEPS,
            'percentage' => (int)round(($iReadyCount / self::TOTAL_STEPS) * 100)
        ];
    }

    /**
     * @param iterable<mixed> $mMemberships
     */
    private static function hasPaidMembership(iterable $mMemberships): bool
    {
        foreach ($mMemberships as $mMembership) {
            $iEnabled = (int)self::getValue($mMembership, 'enable');
            $fPrice = (float)self::getValue($mMembership, 'price');
            if ($iEnabled === 1 && $fPrice > 0) {
                return true;
            }
        }

        return false;
    }

    private static function getValue(mixed $mMembership, string $sProperty): mixed
    {
        if (is_array($mMembership)) {
            return $mMembership[$sProperty] ?? null;
        }

        return is_object($mMembership) ? ($mMembership->{$sProperty} ?? null) : null;
    }
}
