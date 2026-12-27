<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Mail\Models;

use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\MailModel;
use PHPUnit\Framework\TestCase;

final class MessageStateTest extends TestCase
{
    private \PDO $oDatabase;

    protected function setUp(): void
    {
        $this->oDatabase = PHP_VERSION_ID >= 80400 ? new \Pdo\Sqlite('sqlite::memory:') : new \PDO('sqlite::memory:');
        $this->oDatabase->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $fnFindInSet = static fn ($sValue, $sSet) => (int)in_array($sValue, explode(',', $sSet), true);
        if ($this->oDatabase instanceof \Pdo\Sqlite) {
            $this->oDatabase->createFunction('FIND_IN_SET', $fnFindInSet, 2);
        } else {
            // PHP 8.3 predates the driver-specific PDO subclasses.
            $this->oDatabase->sqliteCreateFunction('FIND_IN_SET', $fnFindInSet, 2);
        }
        $this->oDatabase->exec("CREATE TABLE ph7_messages (messageId INTEGER PRIMARY KEY, sender INTEGER, recipient INTEGER, status INTEGER DEFAULT 1, trash TEXT DEFAULT '', toDelete TEXT DEFAULT '')");
        $this->oDatabase->exec('CREATE TABLE ph7_members (profileId INTEGER, username TEXT, firstName TEXT)');
        $this->oDatabase->exec('INSERT INTO ph7_messages (messageId, sender, recipient) VALUES (1, 10, 20)');
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');

        require_once PH7_PATH_SYS_MOD . 'mail/models/MailModel.php';
    }

    public function testDeletionPreservesBothParticipantsAndTrashState(): void
    {
        $oModel = new MailModel();
        self::assertTrue($oModel->setTo(20, 1, MailModel::TRASH_MODE));
        self::assertTrue($oModel->setTo(10, 1, MailModel::DELETE_MODE));
        self::assertSame('sender', $oModel->getMsg(1)->toDelete);
        self::assertTrue($oModel->setTo(20, 1, MailModel::DELETE_MODE));
        self::assertTrue($oModel->setTo(10, 1, MailModel::DELETE_MODE));
        self::assertSame('sender,recipient', $oModel->getMsg(1)->toDelete);
        self::assertSame('recipient', $oModel->getMsg(1)->trash);
        self::assertTrue($oModel->setTo(20, 1, MailModel::RESTORE_MODE));
        self::assertSame('sender,recipient', $oModel->getMsg(1)->toDelete);
        self::assertSame('', $oModel->getMsg(1)->trash);
        self::assertFalse($oModel->readMsg(20, 1));
        self::assertFalse($oModel->readSentMsg(10, 1));
    }

    public function testUnreadCountFollowsRecipientInboxState(): void
    {
        $oModel = new MailModel();
        self::assertSame(1, MailModel::countUnreadMsg(20));
        self::assertSame(0, MailModel::countUnreadMsg(30));

        self::assertTrue($oModel->setTo(10, 1, MailModel::DELETE_MODE));
        self::assertSame(1, MailModel::countUnreadMsg(20));
        self::assertTrue($oModel->setTo(20, 1, MailModel::TRASH_MODE));
        self::assertSame(0, MailModel::countUnreadMsg(20));
        self::assertTrue($oModel->setTo(20, 1, MailModel::RESTORE_MODE));
        self::assertSame(1, MailModel::countUnreadMsg(20));
        self::assertTrue($oModel->setTo(20, 1, MailModel::DELETE_MODE));
        self::assertSame(0, MailModel::countUnreadMsg(20));
    }

    public function testLegacySelfAddressedMessageCanBeRestored(): void
    {
        $this->oDatabase->exec('INSERT INTO ph7_messages (messageId, sender, recipient) VALUES (2, 10, 10)');
        $oModel = new MailModel();
        self::assertTrue($oModel->setTo(10, 2, MailModel::TRASH_MODE));
        self::assertSame('sender,recipient', $oModel->getMsg(2)->trash);
        self::assertTrue($oModel->setTo(10, 2, MailModel::RESTORE_MODE));
        self::assertSame('', $oModel->getMsg(2)->trash);
        self::assertNotFalse($oModel->readMsg(10, 2));
    }

    public function testUnrelatedMemberCannotChangeMessageState(): void
    {
        $oModel = new MailModel();
        foreach (MailModel::MODES as $sMode) {
            self::assertFalse($oModel->setTo(30, 1, $sMode));
        }
        self::assertSame('', $oModel->getMsg(1)->trash);
        self::assertSame('', $oModel->getMsg(1)->toDelete);
    }
}
