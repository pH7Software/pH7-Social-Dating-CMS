<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

final class PrivacyCore
{
    public const ALL = 'all';
    public const NO = 'no';
    public const YES = 'yes';
    public const ONLY_ME = 'only_me';
    public const ONLY_USERS = 'only_members';

    public static function canBypassProfilePrivacy(bool $bIsAdmin): bool
    {
        return $bIsAdmin && !UserCore::isAdminLoggedAs();
    }

    public static function canViewProfile(
        ?string $sPrivacySetting,
        int $iProfileId,
        int $iVisitorId,
        bool $bIsAdmin = false
    ): bool {
        if (self::canBypassProfilePrivacy($bIsAdmin) || ($iProfileId > 0 && $iProfileId === $iVisitorId)) {
            return true;
        }

        if ($sPrivacySetting === self::ALL) {
            return true;
        }

        return $sPrivacySetting === self::ONLY_USERS && $iVisitorId > 0;
    }
}
