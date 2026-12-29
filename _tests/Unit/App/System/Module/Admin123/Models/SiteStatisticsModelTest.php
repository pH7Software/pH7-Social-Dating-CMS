<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin123\Models;

require_once PH7_PATH_SYS_MOD . 'admin123/models/SiteStatisticsModel.php';
require_once PH7_PATH_SYS_MOD . 'admin123/models/ApprovalWeekModel.php';

use PH7\ApprovalWeekModel;
use PH7\DbTableName;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\SiteStatisticsModel;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SiteStatisticsModelTest extends TestCase
{
    private \PDO $oDatabase;

    protected function setUp(): void
    {
        if (!defined('PH7_GHOST_USERNAME')) {
            define('PH7_GHOST_USERNAME', 'ghost');
        }
        $this->oDatabase = PHP_VERSION_ID >= 80400 ? new \Pdo\Sqlite('sqlite::memory:') : new \PDO('sqlite::memory:');
        $this->oDatabase->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'qa_');

        foreach (['members', 'affiliates', 'admins'] as $sTable) {
            $this->oDatabase->exec("CREATE TABLE qa_$sTable (username TEXT, sex TEXT, joinDate TEXT, lastActivity TEXT)");
        }
        $this->oDatabase->exec('ALTER TABLE qa_members ADD active INTEGER DEFAULT 1');
        $this->oDatabase->exec('ALTER TABLE qa_members ADD ban INTEGER DEFAULT 0');
    }

    public function testEachCalendarBoundaryAndGenderUseTheSameInstant(): void
    {
        $oInsert = $this->oDatabase->prepare('INSERT INTO qa_members (username, sex, joinDate, lastActivity) VALUES (?, ?, ?, ?)');
        foreach ([
            ['old', 'male', '2023-12-31 23:59:59', '2024-04-03 00:00:00'],
            ['newyear', 'female', '2024-01-01 00:00:00', null],
            ['leap', 'male', '2024-02-29 12:00:00', '2024-03-31 23:59:59'],
            ['sunday', 'female', '2024-03-31 23:59:59', null],
            ['monday', 'couple', '2024-04-01 00:00:00', '2024-04-01 12:00:00'],
            ['yesterday', 'male', '2024-04-02 23:59:59', null],
            ['midnight', 'female', '2024-04-03 00:00:00', '2024-04-03 06:30:00'],
            ['now', 'male', '2024-04-03 06:30:00', null],
            ['future', 'male', '2024-04-03 06:30:01', '2024-04-03 06:30:01'],
            ['import', 'female', null, null],
            [PH7_GHOST_USERNAME, 'couple', '2024-04-03 06:15:00', '2024-04-03 06:15:00'],
        ] as $aRow) {
            $oInsert->execute($aRow);
        }
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-03 06:30:00 Pacific/Auckland'));
        $aAccounts = $oReport->accounts();
        $aMembers = $aAccounts['joined'][DbTableName::MEMBER];
        self::assertSame([2, 4, 4, 7, 9], array_values($aMembers['all']));
        self::assertSame([1, 2, 2, 3, 4], array_values($aMembers['male']));
        self::assertSame([1, 1, 1, 3, 4], array_values($aMembers['female']));
        self::assertSame([0, 1, 1, 1, 1], array_values($aMembers['couple']));
        self::assertSame([2, 3, 3, 4, 4], array_values($aAccounts['active'][DbTableName::MEMBER]['all']));
        $aDays = $oReport->registrationReport()['days'];
        self::assertSame([0, 0, 0, 1, 1, 1, 2], array_column($aDays, 'all'));
        self::assertSame($aMembers['all']['today'], $aDays['2024-04-03']['all']);
        self::assertSame(1, $aDays['2024-04-01']['couple']);
        self::assertSame(0, $aAccounts['joined'][DbTableName::AFFILIATE]['all']['all']);
        self::assertArrayNotHasKey('couple', $aAccounts['joined'][DbTableName::ADMIN]);
    }

    public function testUndatedMembersExplainTheAllTimeTotalWithoutChangingCalendarCounts(): void
    {
        $oInsert = $this->oDatabase->prepare('INSERT INTO qa_members (username, sex, joinDate) VALUES (?, ?, ?)');
        foreach ([
            ['import1', 'female', null],
            ['import2', 'male', '0000-00-00 00:00:00'],
            ['import3', 'couple', null],
            ['today', 'female', '2025-01-01 00:00:00'],
            ['later', 'male', '2025-01-01 00:00:01'],
            [PH7_GHOST_USERNAME, 'female', null],
        ] as $aRow) {
            $oInsert->execute($aRow);
        }

        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2025-01-01 00:00:00 Pacific/Auckland'));
        $aAccounts = $oReport->accounts();
        $aJoined = $aAccounts['joined'][DbTableName::MEMBER];
        self::assertSame(['all' => 3, 'female' => 1, 'male' => 1, 'couple' => 1], $aAccounts['undated'][DbTableName::MEMBER]);
        self::assertSame([1, 1, 1, 1, 4], array_values($aJoined['all']));
        self::assertSame([0, 0, 0, 0, 0, 0, 1], array_column($oReport->registrationReport()['days'], 'all'));
        self::assertSame([0, 0], array_column($oReport->registrationReport()['weeks'], 'all'));
        self::assertSame(0, $aAccounts['undated'][DbTableName::ADMIN]['all']);
    }

    public function testCompletedWeeksExcludeTodayAndIncludeEmptyDaysAcrossDaylightSaving(): void
    {
        $oInsert = $this->oDatabase->prepare('INSERT INTO qa_members (username, sex, joinDate, lastActivity) VALUES (?, ?, ?, NULL)');
        foreach ([
            ['outside', 'male', '2024-03-26 23:59:59'],
            ['first', 'female', '2024-03-27 00:00:00'],
            ['last', 'male', '2024-04-02 23:59:59'],
            ['next', 'couple', '2024-04-03 00:00:00'],
            ['dst', 'male', '2024-04-07 02:30:00'],
            ['end', 'male', '2024-04-09 23:59:59'],
            ['partial', 'female', '2024-04-10 00:00:00'],
            [PH7_GHOST_USERNAME, 'couple', '2024-04-09 23:58:00'],
        ] as $aRow) {
            $oInsert->execute($aRow);
        }
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-10 00:15:00 Pacific/Auckland'));
        $aReport = $oReport->registrationReport();
        self::assertSame(['email' => 0, 'manual' => 0, 'sms' => 0], $aReport['pending']);
        self::assertSame([0, 0, 0, 1, 0, 1, 1], array_column($aReport['days'], 'all'));
        self::assertSame([
            ['start' => '2024-04-03', 'end' => '2024-04-09', 'all' => 3, 'female' => 0, 'male' => 2, 'couple' => 1],
            ['start' => '2024-03-27', 'end' => '2024-04-02', 'all' => 2, 'female' => 1, 'male' => 1, 'couple' => 0],
        ], $aReport['weeks']);
    }

    public function testLateEveningClockChangeKeepsBothSignupWeeksComplete(): void
    {
        // Nuuk skipped 23:00 on March 30. Reusing the report time on that date rolls it into Sunday.
        $this->createMailFixture();
        $this->oDatabase->exec("INSERT INTO qa_members (profileId, username, sex, joinDate, lastActivity, active) VALUES
            (2, 'earlier', 'male', '2024-03-29 23:59:59', '2024-03-30 00:00:00', 3),
            (3, 'saturday', 'female', '2024-03-30 00:00:00', NULL, 3),
            (4, 'sunday', 'couple', '2024-03-31 00:00:00', NULL, 1),
            (5, 'today', 'male', '2024-04-06 23:30:00', NULL, 1)");
        $this->oDatabase->exec("INSERT INTO qa_messages (sender, recipient, sendDate) VALUES
            (2, 4, '2024-03-31 12:00:00'), (3, 4, '2024-03-31 13:00:00')");
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-06 23:30:00 America/Nuuk'));
        $aReport = $oReport->registrationReport();
        self::assertSame([
            ['start' => '2024-03-30', 'end' => '2024-04-05', 'all' => 2, 'female' => 1, 'male' => 0, 'couple' => 1],
            ['start' => '2024-03-23', 'end' => '2024-03-29', 'all' => 1, 'female' => 0, 'male' => 1, 'couple' => 0],
        ], $aReport['weeks']);
        self::assertSame(['sent' => 1, 'answered' => 0], $oReport->firstWeekMessages());
        self::assertSame(1, $aReport['pending']['manual']);
        self::assertSame(1, $aReport['previous_pending']['manual']);
        self::assertSame(1, $aReport['previous_week_active']);
        self::assertSame([1, 0, 0, 0, 0, 0, 1], array_column($aReport['days'], 'all'));
    }

    public function testReviewWeekMatchesTheManualCountAcrossPagesAndAfterApproval(): void
    {
        $this->oDatabase->exec('ALTER TABLE qa_members ADD profileId INTEGER');
        $this->oDatabase->exec('ALTER TABLE qa_members ADD groupId INTEGER DEFAULT 2');
        $this->oDatabase->exec('CREATE TABLE qa_memberships (groupId INTEGER, name TEXT)');
        $this->oDatabase->exec("INSERT INTO qa_memberships VALUES (2, 'Free')");
        $this->oDatabase->exec("INSERT INTO qa_members (profileId, username, joinDate, active, ban, sex) VALUES
            (1, 'before', '2024-02-25 23:59:59', 3, 0, 'female'),
            (2, 'first', '2024-02-26 00:00:00', 3, 0, 'female'),
            (3, 'second', '2024-02-26 00:00:00', 3, 0, 'female'),
            (4, 'last', '2024-03-03 23:59:59', 3, 0, 'female'),
            (5, 'today', '2024-03-04 00:00:00', 3, 0, 'female'),
            (6, 'banned', '2024-02-29 12:00:00', 3, 1, 'female'),
            (7, 'ghost', '2024-02-29 12:00:00', 3, 0, 'female'),
            (8, 'email', '2024-02-29 12:00:00', 2, 0, 'female'),
            (9, 'sms', '2024-02-29 12:00:00', 4, 0, 'female')");

        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-03-04 10:00:00'));
        $aReport = $oReport->registrationReport();
        $oWeek = ApprovalWeekModel::fromStart($aReport['weeks'][0]['start']);
        self::assertNotNull($oWeek);
        self::assertSame($aReport['weeks'][0]['end'], $oWeek->end());
        self::assertSame($aReport['pending']['manual'], $oWeek->total());
        self::assertSame(['first', 'second'], array_column($oWeek->members(0, 2), 'username'));
        self::assertSame(['last'], array_column($oWeek->members(2, 2), 'username'));
        $this->oDatabase->exec('UPDATE qa_members SET active = 1 WHERE profileId IN (2, 3, 4)');
        self::assertSame(0, $oWeek->total());
        self::assertSame([], $oWeek->members(0, 2));
        self::assertNull(ApprovalWeekModel::fromStart('2024-02-30'));
        self::assertNull(ApprovalWeekModel::fromStart('today'));
    }

    public function testPendingStepsFollowTheTwoCompleteSignupWeeksUntilActivation(): void
    {
        $oInsert = $this->oDatabase->prepare('INSERT INTO qa_members (username, sex, joinDate, active, ban) VALUES (?, ?, ?, ?, ?)');
        foreach ([
            ['outside', 'male', '2024-03-26 23:59:59', 2, 0],
            ['oldest', 'female', '2024-03-27 00:00:00', 3, 0],
            ['blocked', 'female', '2024-03-27 00:00:00', 4, 1],
            ['earlier', 'male', '2024-04-02 23:59:59', 2, 0],
            ['first', 'female', '2024-04-03 00:00:00', 2, 0],
            ['again', 'male', '2024-04-09 12:00:00', 2, 0],
            ['review', 'male', '2024-04-09 12:00:00', 3, 0],
            ['sms', 'male', '2024-04-09 23:59:59', 4, 0],
            ['approved', 'male', '2024-04-09 18:00:00', 1, 0],
            ['declined', 'male', '2024-04-09 18:00:00', 0, 0],
            ['banned', 'male', '2024-04-09 18:00:00', 2, 1],
            [PH7_GHOST_USERNAME, 'male', '2024-04-09 18:00:00', 2, 0],
            ['today', 'male', '2024-04-10 00:00:00', 3, 0],
            ['undated', 'male', null, 4, 0],
        ] as $aRow) {
            $oInsert->execute($aRow);
        }

        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-10 00:15:00 Pacific/Auckland'));
        $aReport = $oReport->registrationReport();
        self::assertSame(7, $aReport['weeks'][0]['all']);
        self::assertSame(6, $aReport['weeks'][0]['male']);
        self::assertSame(['email' => 2, 'manual' => 1, 'sms' => 1], $aReport['pending']);
        self::assertSame(['email' => 1, 'manual' => 1, 'sms' => 0], $aReport['previous_pending']);

        $this->oDatabase->exec("UPDATE qa_members SET active = 1 WHERE username IN ('again', 'oldest', 'earlier')");
        $aUpdated = $oReport->registrationReport();
        self::assertSame(['email' => 0, 'manual' => 0, 'sms' => 0], $aUpdated['previous_pending']);
        self::assertSame(['email' => 1, 'manual' => 1, 'sms' => 1], $aUpdated['pending']);
        self::assertSame($aReport['weeks'], $aUpdated['weeks']);
    }

    public function testLaterActivityUsesOnlyTheEarlierSignupWeekAndStopsAtReportTime(): void
    {
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-10 12:00:00 Pacific/Auckland'));
        self::assertSame(0, $oReport->registrationReport()['previous_week_active']);

        $oInsert = $this->oDatabase->prepare('INSERT INTO qa_members (username, sex, joinDate, lastActivity) VALUES (?, ?, ?, ?)');
        foreach ([
            ['before', 'male', '2024-03-26 23:59:59', '2024-04-05 10:00:00'],
            ['first', 'female', '2024-03-27 00:00:00', '2024-04-03 00:00:00'],
            ['last', 'female', '2024-04-02 23:59:59', '2024-04-10 12:00:00'],
            ['early', 'female', '2024-04-02 12:00:00', '2024-04-02 23:59:59'],
            ['future', 'female', '2024-04-02 12:00:00', '2024-04-10 12:00:01'],
            ['unknown', 'female', '2024-04-02 12:00:00', null],
            ['newer', 'male', '2024-04-03 00:00:00', '2024-04-08 12:00:00'],
            [PH7_GHOST_USERNAME, 'male', '2024-04-01 09:00:00', '2024-04-09 12:00:00'],
        ] as $aRow) {
            $oInsert->execute($aRow);
        }

        $aReport = $oReport->registrationReport();
        self::assertSame([1, 5], array_column($aReport['weeks'], 'all'));
        self::assertSame(2, $aReport['previous_week_active']);
    }

    private function createMailFixture(): void
    {
        if (!defined('PH7_GHOST_ID')) {
            define('PH7_GHOST_ID', 1);
        }
        $fnAddDays = static fn (?string $sDate, int $iDays): ?string => $sDate === null
            ? null : (new \DateTimeImmutable($sDate))->modify("+$iDays days")->format('Y-m-d H:i:s');
        if ($this->oDatabase instanceof \Pdo\Sqlite) {
            $this->oDatabase->createFunction('ADDDATE', $fnAddDays, 2);
        } else {
            $this->oDatabase->sqliteCreateFunction('ADDDATE', $fnAddDays, 2);
        }
        $this->oDatabase->exec('ALTER TABLE qa_members ADD profileId INTEGER');
        // The report must work without subjects, message bodies or profile details.
        $this->oDatabase->exec("CREATE TABLE qa_messages (sender INTEGER, recipient INTEGER, sendDate TEXT, toDelete TEXT DEFAULT '')");
    }

    public function testFirstWeekMailCountsMembersOnceAndRequiresALaterMessageFromTheSameRecipient(): void
    {
        $this->createMailFixture();
        $this->oDatabase->exec("INSERT INTO qa_members (profileId, username, joinDate) VALUES
            (1, 'ghost', '2024-12-27 00:00:00'), (2, 'both', '2024-12-23 00:00:00'),
            (3, 'outgoing', '2024-12-29 23:59:59'), (4, 'too-new', '2024-12-30 00:00:00'),
            (5, 'older', '2024-12-22 23:59:59'), (6, 'ignored', '2024-12-25 12:00:00'),
            (7, 'other', '2024-11-02 13:00:00'), (8, 'another', '2024-11-06 08:00:00')");
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2025-01-06 14:55:05'));

        self::assertSame(['sent' => 0, 'answered' => 0], $oReport->firstWeekMessages());
        $this->oDatabase->exec("INSERT INTO qa_messages (sender, recipient, sendDate) VALUES
            (2, 7, '2024-12-23 00:00:00'), (2, 7, '2024-12-24 04:00:00'),
            (2, 8, '2024-12-24 05:00:00'), (7, 2, '2024-12-29 23:59:59'),
            (3, 7, '2024-12-30 00:00:00'), (7, 3, '2024-12-30 00:00:00'),
            (7, 3, '2024-12-29 23:59:59'), (8, 3, '2024-12-31 01:00:00'),
            (7, 3, '2025-01-05 23:59:59'),
            (6, 0, '2024-12-26 14:00:00'), (6, 1, '2024-12-26 14:00:00'),
            (6, 6, '2024-12-26 14:00:00'), (6, 7, '2024-12-25 11:59:59'),
            (6, 7, '2025-01-01 12:00:00'), (6, 7, NULL),
            (4, 7, '2024-12-30 00:00:00'), (5, 7, '2024-12-23 00:00:00'),
            (1, 2, '2024-12-28 00:00:00')");
        self::assertSame(['sent' => 2, 'answered' => 1], $oReport->firstWeekMessages());

        $this->oDatabase->exec("UPDATE qa_messages SET toDelete = 'sender' WHERE sender = 7 AND recipient = 2");
        self::assertSame(['sent' => 2, 'answered' => 0], $oReport->firstWeekMessages());
        $this->oDatabase->exec("UPDATE qa_messages SET toDelete = 'recipient' WHERE sender = 3");
        self::assertSame(['sent' => 1, 'answered' => 0], $oReport->firstWeekMessages());
    }

    public function testMidnightClockChangeDoesNotShiftPreviousCalendarBoundaries(): void
    {
        // Cairo skipped midnight on 26 April. The other periods still start at 00:00.
        $this->oDatabase->exec("INSERT INTO qa_members (username, sex, joinDate, lastActivity) VALUES
            ('year', 'male', '2024-01-01 00:00:00', NULL),
            ('month', 'female', '2024-04-01 00:30:00', NULL),
            ('week', 'couple', '2024-04-22 00:59:59', NULL),
            ('today', 'male', '2024-04-26 01:00:00', NULL)");
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-04-26 12:00:00 Africa/Cairo'));
        $aMembers = $oReport->accounts()['joined'][DbTableName::MEMBER];

        self::assertSame([1, 2, 3, 4, 4], array_values($aMembers['all']));
        self::assertSame(1, $aMembers['female']['month']);
        self::assertSame(2, $aMembers['male']['year']);
        self::assertSame($aMembers['all']['today'], $oReport->registrationReport()['days']['2024-04-26']['all']);
    }

    public function testOnlyMembersHaveAnInstallerPlaceholder(): void
    {
        foreach (['members', 'affiliates', 'admins'] as $sTable) {
            $oInsert = $this->oDatabase->prepare(
                "INSERT INTO qa_$sTable (username, sex, joinDate, lastActivity) VALUES (?, 'female', ?, ?)"
            );
            $oInsert->execute([PH7_GHOST_USERNAME, '2025-01-01 00:00:00', '2025-01-06 09:00:00']);
        }

        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2025-01-06 09:00:00 Pacific/Auckland'));
        $aAccounts = $oReport->accounts();
        foreach ([DbTableName::ADMIN, DbTableName::AFFILIATE] as $sRole) {
            foreach (['all', 'female'] as $sGroup) {
                self::assertSame([0, 0, 1, 1, 1], array_values($aAccounts['joined'][$sRole][$sGroup]));
                self::assertSame([1, 1, 1, 1, 1], array_values($aAccounts['active'][$sRole][$sGroup]));
            }
        }
        foreach (['joined', 'active'] as $sMetric) {
            self::assertSame([0, 0, 0, 0, 0], array_values($aAccounts[$sMetric][DbTableName::MEMBER]['all']));
        }
        self::assertSame([0, 0], array_column($oReport->registrationReport()['weeks'], 'all'));
    }

    public function testWeekCanCrossNewYearWithoutResettingAtTheStartOfTheMonth(): void
    {
        $this->oDatabase->exec("INSERT INTO qa_admins VALUES ('first', 'male', '2024-12-30 00:00:00', null)");
        $this->oDatabase->exec("INSERT INTO qa_affiliates VALUES ('other', 'female', '2025-01-01 00:00:00', null)");
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2025-01-01 00:00:00 America/Chicago'));
        $aJoined = $oReport->accounts()['joined'];
        self::assertSame([0, 1, 0, 0, 1], array_values($aJoined[DbTableName::ADMIN]['male']));
        self::assertSame([1, 1, 1, 1, 1], array_values($aJoined[DbTableName::AFFILIATE]['female']));
        self::assertSame(array_fill(0, 7, 0), array_column($oReport->registrationReport()['days'], 'all'));
    }

    public function testPostsMessagesAndCommentsUseIndependentCalendarCounts(): void
    {
        foreach (['blogs', 'notes', 'messages', 'comments_profile', 'comments_picture', 'comments_video', 'comments_blog', 'comments_note'] as $sTable) {
            $sDate = $sTable === 'messages' ? 'sendDate' : 'createdDate';
            $this->oDatabase->exec("CREATE TABLE qa_$sTable ($sDate TEXT, approved INTEGER DEFAULT 1)");
            $this->oDatabase->exec("INSERT INTO qa_$sTable ($sDate) VALUES ('2024-03-01 00:00:00'), ('2024-03-31 23:59:59'), ('2023-12-31 23:30:00')");
        }
        $this->oDatabase->exec("INSERT INTO qa_notes VALUES ('2024-03-31 21:00:00', 0)");
        $oReport = new SiteStatisticsModel(new \DateTimeImmutable('2024-03-31 23:59:59 Europe/Paris'));
        $aContent = $oReport->content();
        self::assertCount(8, $aContent);
        foreach ($aContent as $aValues) {
            self::assertSame([1, 1, 2, 2, 3], array_values($aValues));
        }
    }
}
