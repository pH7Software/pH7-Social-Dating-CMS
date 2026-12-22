<?php

/**
 * @author Pierre-Henry Soria <hello@ph7builder.com>
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin\Inc\Classes;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/MarketplaceDiscovery.php';

use PH7\MarketplaceDiscovery;
use PHPUnit\Framework\TestCase;

final class MarketplaceDiscoveryTest extends TestCase
{
    public function testInvitationAppearsOnlyDuringTheFirstMonthAfterSevenFullDays(): void
    {
        $iCreated = 1797926400;
        self::assertFalse(MarketplaceDiscovery::isEligible($iCreated, $iCreated - 1));
        self::assertFalse(MarketplaceDiscovery::isEligible($iCreated, $iCreated + 7 * 86400 - 1));
        self::assertTrue(MarketplaceDiscovery::isEligible($iCreated, $iCreated + 7 * 86400));
        self::assertTrue(MarketplaceDiscovery::isEligible($iCreated, $iCreated + 30 * 86400 - 1));
        self::assertFalse(MarketplaceDiscovery::isEligible($iCreated, $iCreated + 30 * 86400));
        self::assertFalse(MarketplaceDiscovery::isEligible(0, 7 * 86400));
    }
}
