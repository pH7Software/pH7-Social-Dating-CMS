<?php

/**
 * @author Pierre-Henry Soria <hello@ph7builder.com>
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

final class MarketplaceDiscovery
{
    private const FIRST_WEEK_SECONDS = 7 * 86400;
    private const DISCOVERY_WINDOW_SECONDS = 30 * 86400;

    public static function isEligible(int $iSiteCreationDate, int $iNow): bool
    {
        $iSiteAge = $iNow - $iSiteCreationDate;

        return $iSiteCreationDate > 0
            && $iSiteAge >= self::FIRST_WEEK_SECONDS
            && $iSiteAge < self::DISCOVERY_WINDOW_SECONDS;
    }
}
