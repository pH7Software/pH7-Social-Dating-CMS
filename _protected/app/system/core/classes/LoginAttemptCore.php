<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2026, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Model\Security as SecurityModel;

/**
 * Shared login-attempt policy for members, affiliates, admins and 2FA.
 *
 * Keeping the role mapping here ensures every credential and verification
 * flow uses the same attempt table and settings.
 */
final class LoginAttemptCore
{
    public static function isEnabled(string $sMod): bool
    {
        $aConfig = self::getConfig($sMod);

        return (bool)DbConfig::getSetting('is' . $aConfig['role'] . 'LoginAttempt');
    }

    public static function getMaxAttempts(string $sMod): int
    {
        $aConfig = self::getConfig($sMod);

        return (int)DbConfig::getSetting('max' . $aConfig['role'] . 'LoginAttempts');
    }

    public static function getTimeDelay(string $sMod): int
    {
        $aConfig = self::getConfig($sMod);

        return (int)DbConfig::getSetting('login' . $aConfig['role'] . 'AttemptTime');
    }

    public static function getAttemptTable(string $sMod): string
    {
        return self::getConfig($sMod)['attemptTable'];
    }

    public static function getUserTable(string $sMod): string
    {
        return self::getConfig($sMod)['userTable'];
    }

    public static function isAllowed(
        string $sMod,
        string $sEmail,
        object $oView,
        SecurityModel $oSecurityModel,
        bool $bAlwaysEnforce = false
    ): bool {
        if (!$bAlwaysEnforce && !self::isEnabled($sMod)) {
            return true;
        }

        return $oSecurityModel->checkLoginAttempt(
            self::getMaxAttempts($sMod),
            self::getTimeDelay($sMod),
            $sEmail,
            $oView,
            self::getAttemptTable($sMod),
            self::getUserTable($sMod)
        );
    }

    public static function recordFailure(
        string $sMod,
        SecurityModel $oSecurityModel,
        bool $bAlwaysEnforce = false
    ): void {
        if ($bAlwaysEnforce || self::isEnabled($sMod)) {
            $oSecurityModel->addLoginAttempt(self::getAttemptTable($sMod));
        }
    }

    public static function clear(string $sMod, SecurityModel $oSecurityModel): void
    {
        $oSecurityModel->clearLoginAttempts(self::getAttemptTable($sMod));
    }

    /**
     * @return array{role: string, attemptTable: string, userTable: string}
     */
    private static function getConfig(string $sMod): array
    {
        switch ($sMod) {
            case 'affiliate':
                return [
                    'role' => 'Affiliate',
                    'attemptTable' => DbTableName::AFFILIATE_ATTEMPT_LOGIN,
                    'userTable' => DbTableName::AFFILIATE,
                ];
            case PH7_ADMIN_MOD:
                return [
                    'role' => 'Admin',
                    'attemptTable' => DbTableName::ADMIN_ATTEMPT_LOGIN,
                    'userTable' => DbTableName::ADMIN,
                ];
            case 'user':
                return [
                    'role' => 'User',
                    'attemptTable' => DbTableName::MEMBER_ATTEMPT_LOGIN,
                    'userTable' => DbTableName::MEMBER,
                ];
            default:
                throw new \InvalidArgumentException(sprintf('Invalid login-attempt module: %s', $sMod));
        }
    }
}
