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
     * Check local settings only. A missing report is distinct from a disabled module.
     *
     * @return array<string, bool|int|string>|null
     */
    public static function check(bool $bPaymentModuleEnabled): ?array
    {
        if (!$bPaymentModuleEnabled) {
            return self::evaluate(false, [], []);
        }

        // The admin autoloader only searches the active module and core classes.
        $sPaymentPath = PH7_PATH_SYS_MOD . 'payment/';
        $sConfigFile = $sPaymentPath . PH7_CONFIG . PH7_CONFIG_FILE;
        if (!is_readable($sConfigFile)) {
            return null;
        }

        try {
            require_once $sPaymentPath . 'inc/class/PaymentGatewayConfig.php';
            $aConfig = parse_ini_file($sConfigFile, true, INI_SCANNER_TYPED);
            $aSettings = $aConfig['module.setting'] ?? null;
            if (!is_array($aSettings)) {
                return null;
            }

            $mMemberships = (new UserCoreModel())->getMemberships();

            return self::evaluate(
                true,
                $mMemberships instanceof \stdClass ? [$mMemberships] : $mMemberships,
                PaymentGatewayConfig::getAvailability($aSettings),
                $aSettings['sandbox.enabled'] ?? null
            );
        } catch (\Throwable) {
            // An unavailable check must not hide the rest of the dashboard.
            return null;
        }
    }

    /**
     * @param iterable<mixed>    $mMemberships
     * @param array<string,bool> $aGatewayAvailability
     *
     * @return array{
     *     payment_module:bool,
     *     paid_membership:bool,
     *     payment_gateway:bool,
     *     mode_notice:string,
     *     ready_count:int,
     *     total_count:int,
     *     percentage:int
     * }
     */
    public static function evaluate(
        bool $bPaymentModuleEnabled,
        iterable $mMemberships,
        array $aGatewayAvailability,
        mixed $mSandbox = null
    ): array {
        $bPaidMembership = $bPaymentModuleEnabled && self::hasPaidMembership($mMemberships);
        $bGatewayConfigured = $bPaymentModuleEnabled && in_array(true, $aGatewayAvailability, true);
        $bSandbox = match ($mSandbox) {
            1, true, '1' => true,
            0, false, '0' => false,
            default => null
        };
        $bPaymentGateway = $bGatewayConfigured && $bSandbox !== null;
        $iReadyCount = (int)$bPaymentModuleEnabled + (int)$bPaidMembership + (int)$bPaymentGateway;

        return [
            'payment_module' => $bPaymentModuleEnabled,
            'paid_membership' => $bPaidMembership,
            'payment_gateway' => $bPaymentGateway,
            'mode_notice' => $bGatewayConfigured ? self::modeNotice($bSandbox, $bPaidMembership) : '',
            'ready_count' => $iReadyCount,
            'total_count' => self::TOTAL_STEPS,
            'percentage' => (int)round(($iReadyCount / self::TOTAL_STEPS) * 100)
        ];
    }

    private static function modeNotice(?bool $bSandbox, bool $bPaidMembership): string
    {
        return match ($bSandbox) {
            true => $bPaidMembership
                ? t('Sandbox mode is on. Test a purchase with a sandbox account and check that the member gets access.')
                : t('Sandbox mode is on. Test payments do not collect real money.'),
            false => t('Live mode is on. A purchase here can charge real money. Use a staging site in sandbox mode for tests.'),
            null => t('Check the payment mode before testing. A purchase could charge real money.')
        };
    }

    /**
     * @param iterable<mixed> $mMemberships
     */
    private static function hasPaidMembership(iterable $mMemberships): bool
    {
        require_once PH7_PATH_SYS_MOD . 'payment/inc/class/PaymentCheckout.php';

        foreach ($mMemberships as $mMembership) {
            if (PaymentCheckout::isPurchasableMembership($mMembership)) {
                return true;
            }
        }

        return false;
    }
}
