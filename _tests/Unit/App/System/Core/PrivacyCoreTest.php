<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core;

use PH7\PrivacyCore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PrivacyCoreTest extends TestCase
{
    #[DataProvider('profileVisibilityProvider')]
    public function testProfileVisibilityRequiresTheConfiguredAudience(
        ?string $sPrivacySetting,
        int $iProfileId,
        int $iVisitorId,
        bool $bIsAdmin,
        bool $bExpected
    ): void {
        self::assertSame(
            $bExpected,
            PrivacyCore::canViewProfile($sPrivacySetting, $iProfileId, $iVisitorId, $bIsAdmin)
        );
    }

    public static function profileVisibilityProvider(): array
    {
        return [
            'public for a guest' => [PrivacyCore::ALL, 42, 0, false, true],
            'members-only for a guest' => [PrivacyCore::ONLY_USERS, 42, 0, false, false],
            'members-only for a member' => [PrivacyCore::ONLY_USERS, 42, 17, false, true],
            'private profile for its owner' => [PrivacyCore::ONLY_ME, 42, 42, false, true],
            'private profile for another member' => [PrivacyCore::ONLY_ME, 42, 17, false, false],
            'unknown setting fails closed' => ['unexpected', 42, 17, false, false],
            'missing setting fails closed' => [null, 42, 17, false, false],
            'administrator can moderate private profile' => [PrivacyCore::ONLY_ME, 42, 0, true, true]
        ];
    }
}
