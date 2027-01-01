<?php

/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026-2027, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Models;

use PH7\DbTableName;
use PH7\RegistrationCore;
use PH7\UserCoreModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AuthenticationAccountStatusTest extends TestCase
{
    #[DataProvider('accountStatusProvider')]
    public function testAuthenticationRequiresAnExistingUnbannedAndActiveAccount(
        ?\stdClass $oProfile,
        string $sTable,
        bool $bExpected
    ): void {
        self::assertSame($bExpected, UserCoreModel::isProfileEligibleForAuthentication($oProfile, $sTable));
    }

    public static function accountStatusProvider(): array
    {
        return [
            'missing member' => [null, DbTableName::MEMBER, false],
            'incomplete member record' => [(object)['ban' => 0], DbTableName::MEMBER, false],
            'unbanned active member' => [(object)['active' => RegistrationCore::NO_ACTIVATION, 'ban' => 0], DbTableName::MEMBER, true],
            'inactive member' => [(object)['active' => RegistrationCore::EMAIL_ACTIVATION, 'ban' => 0], DbTableName::MEMBER, false],
            'banned member' => [(object)['active' => RegistrationCore::NO_ACTIVATION, 'ban' => 1], DbTableName::MEMBER, false],
            'unbanned admin' => [(object)['ban' => 0], DbTableName::ADMIN, true],
            'banned admin' => [(object)['ban' => 1], DbTableName::ADMIN, false],
            'unbanned active affiliate' => [(object)['active' => RegistrationCore::NO_ACTIVATION, 'ban' => 0], DbTableName::AFFILIATE, true],
            'inactive affiliate' => [(object)['active' => RegistrationCore::MANUAL_ACTIVATION, 'ban' => 0], DbTableName::AFFILIATE, false],
            'banned affiliate' => [(object)['active' => RegistrationCore::NO_ACTIVATION, 'ban' => 1], DbTableName::AFFILIATE, false],
            'unsupported account table' => [(object)['active' => RegistrationCore::NO_ACTIVATION, 'ban' => 0], DbTableName::MEMBER_INFO, false]
        ];
    }
}
