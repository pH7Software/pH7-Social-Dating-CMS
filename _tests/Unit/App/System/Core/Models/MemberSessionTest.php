<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Models;

use PH7\DbTableName;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\RegistrationCore;
use PH7\UserCore;
use PH7\UserCoreModel;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MemberSessionTest extends TestCase
{
    private \PDO $oDatabase;
    private UserCoreModel $oModel;

    protected function setUp(): void
    {
        $this->oDatabase = PHP_VERSION_ID >= 80400 ? new \Pdo\Sqlite('sqlite::memory:') : new \PDO('sqlite::memory:');
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');
        $this->oModel = (new \ReflectionClass(UserCoreModel::class))->newInstanceWithoutConstructor();
        $this->oDatabase->exec(
            'CREATE TABLE ph7_members (profileId INTEGER PRIMARY KEY, email TEXT, password TEXT, active INTEGER, ban INTEGER)'
        );
        $this->oDatabase->prepare('INSERT INTO ph7_members VALUES (42, ?, ?, ?, 0)')->execute([
            'member@example.test', password_hash('initial password', PASSWORD_DEFAULT), RegistrationCore::NO_ACTIVATION
        ]);
    }

    public function testOnlyCurrentCredentialsCanEstablishAMemberSession(): void
    {
        $oMember = $this->oModel->authenticateMember('member@example.test', 'initial password');
        self::assertInstanceOf(\stdClass::class, $oMember);
        $sStamp = UserCore::credentialStamp(42, $oMember->password);
        self::assertTrue(UserCoreModel::isMemberSessionCurrent(42, $sStamp));
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(42, ''));
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(42, UserCore::credentialStamp(43, $oMember->password)));
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(43, $sStamp));
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(42, UserCore::credentialStamp(42, '')));

        $this->oDatabase->exec('UPDATE ph7_members SET ban = 1');
        UserCoreModel::clearAuthenticationStatusCache(DbTableName::MEMBER, 42);
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(42, $sStamp));
    }

    public function testPasswordRotationRevokesExistingSessionsAndRejectsAnOutdatedRehash(): void
    {
        $oMember = $this->oModel->authenticateMember('member@example.test', 'initial password');
        self::assertInstanceOf(\stdClass::class, $oMember);
        $sPrevious = UserCore::credentialStamp(42, $oMember->password);
        self::assertTrue(UserCoreModel::isMemberSessionCurrent(42, $sPrevious));

        $sNewHash = password_hash('replacement password', PASSWORD_DEFAULT);
        $this->oDatabase->prepare('UPDATE ph7_members SET password = ? WHERE profileId = 42')->execute([$sNewHash]);
        UserCoreModel::clearAuthenticationStatusCache(DbTableName::MEMBER, 42);
        self::assertFalse(UserCoreModel::isMemberSessionCurrent(42, $sPrevious));
        self::assertFalse($this->oModel->rehashMemberPassword(42, $oMember->password, $oMember->password));
        self::assertIsInt($this->oModel->authenticateMember('member@example.test', 'initial password'));
        self::assertTrue(UserCoreModel::isMemberSessionCurrent(42, UserCore::credentialStamp(42, $sNewHash)));
    }
}
