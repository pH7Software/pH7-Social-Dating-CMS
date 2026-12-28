<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Tools\Cli\Health;

use PH7\Cli\Health\HealthReport;
use PH7\Cli\Health\ScheduledBackup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HealthReportTest extends TestCase
{
    private string $sProjectRoot;

    protected function setUp(): void
    {
        $this->sProjectRoot = sys_get_temp_dir() . '/ph7-health-' . bin2hex(random_bytes(8));
        foreach ([
            '_protected/app/configs',
            '_protected/app/system/core/assets/cron/_delay',
            '_protected/data/cache',
            '_protected/data/log',
            '_protected/data/tmp',
            '_protected/data/backup',
            'data'
        ] as $sDirectory) {
            self::assertTrue(mkdir($this->sProjectRoot . '/' . $sDirectory, 0775, true));
        }
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->sProjectRoot);
    }

    #[DataProvider('emailTransportProvider')]
    public function testEmailTransportReportsWhatThisProcessCanLoad(
        string $sDsn,
        string $sExpectedStatus,
        ?string $sSendmailPath = null
    ): void {
        $this->writeConfig('production');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => '8.4.7',
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'a-unique-cron-secret'
            ],
            $sDsn,
            sSendmailPath: $sSendmailPath
        );

        $aChecks = $oReport->collect();

        self::assertSame($sExpectedStatus, $this->checkStatus($aChecks, 'Email transport'));
        self::assertSame($sExpectedStatus !== 'pass', $oReport->emailNeedsReview());
        self::assertSame($sExpectedStatus === 'fail', HealthReport::hasFailures($aChecks));
        self::assertStringNotContainsString('private.test', json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public static function emailTransportProvider(): iterable
    {
        yield 'missing local program with arguments' => ['', 'warning', '/missing.private.test/sendmail -t -i'];
        yield 'local directory' => ['', 'warning', __DIR__];
        yield 'relative command' => ['', 'warning', 'sendmail -t'];
        yield 'executable with arguments' => ['', 'pass', PHP_BINARY . ' -t -i'];
        yield 'empty configuration' => ['', 'fail', '  '];
        yield 'SMTP bypasses the missing local program' => ['smtp://relay.private.test', 'pass', '/missing/sendmail'];
        yield 'valid SMTP configuration' => ['  smtp://relay.private.test:587  ', 'pass'];
        yield 'secure SMTP' => ['smtps://relay.private.test:465', 'pass'];
        yield 'invalid syntax' => ['malformed', 'fail'];
        yield 'unsupported provider' => ['missing://relay.private.test', 'fail'];
        yield 'test mail is discarded' => ['null://null', 'warning'];
        yield 'discard with options' => [' null://null?label=private.test ', 'warning'];
        yield 'fallback could discard mail' => ['failover(smtp://relay.private.test null://null)', 'warning'];
        yield 'two SMTP servers' => ['roundrobin(smtp://one.private.test smtp://two.private.test)', 'pass'];
    }

    public function testHealthyInstallationReportsOperationalChecksWithoutSecrets(): void
    {
        $this->writeConfig('production');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (array $aConfig): array => [
                'version' => '8.4.7',
                'schema' => '1.6.7',
                'cron_secret' => 'a-unique-cron-secret'
            ],
            'smtp://relay.example.test:587',
            1_800_000_000
        );

        $aChecks = $oReport->collect();

        self::assertSame('pass', $this->checkStatus($aChecks, 'Site configuration'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Production mode'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Installer lockdown'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Runtime paths'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'MySQL runtime'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Database schema'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Cron configuration'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Email transport'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Cache age'));
        self::assertStringNotContainsString('database-password', json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public function testBackupCheckRequiresACompleteArchiveFromTheLatestDatabaseRun(): void
    {
        $this->writeConfig('production');
        $iNow = 1_800_000_000;
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => '8.4.7',
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'a-unique-cron-secret'
            ],
            'null://null',
            $iNow
        );
        $sRoot = $this->sProjectRoot . '/_protected';
        $sMarker = $sRoot . '/app/system/core/assets/cron/_delay/database.txt';
        file_put_contents($sMarker, (string)($iNow - 60));
        $aDefault = $oReport->collect();
        self::assertSame('pass', $this->checkStatus($aDefault, '96h/Database'));
        self::assertNotContains('Scheduled database backup', array_column($aDefault, 'name'));
        self::assertFalse(HealthReport::hasFailures($aDefault));

        $aStrict = $oReport->collect(bRequireScheduledBackup: true);
        self::assertTrue(HealthReport::hasFailures($aStrict));
        self::assertSame('fail', $this->checkStatus($aStrict, 'Scheduled database backup'));

        $sFolder = $sRoot . '/data/backup/sql/';
        self::assertTrue(mkdir($sFolder));
        $sDump = $this->archiveContents();
        $sGzip = gzencode($sDump, 0);
        self::assertIsString($sGzip);
        $sFile = $sFolder . 'Periodic-database-update.2027-01-15.sql.gz';
        file_put_contents($sFile, $sGzip);
        touch($sFile, $iNow - 61);
        file_put_contents($sFolder . 'Manual.sql.gz', $sGzip);
        touch($sFolder . 'Manual.sql.gz', $iNow);
        self::assertTrue(HealthReport::hasFailures($oReport->collect(bRequireScheduledBackup: true)));

        touch($sFile, $iNow - 60);
        clearstatcache();
        $aVerified = $oReport->collect(bRequireScheduledBackup: true);
        self::assertSame('pass', $this->checkStatus($aVerified, 'Scheduled database backup'));
        self::assertFalse(HealthReport::hasFailures($aVerified));
        self::assertStringNotContainsString($sRoot, json_encode($aVerified, JSON_THROW_ON_ERROR));
        self::assertSame($sGzip, file_get_contents($sFile));
        self::assertSame((string)($iNow - 60), file_get_contents($sMarker));

        file_put_contents($sMarker, (string)($iNow - 194 * 3600));
        touch($sFile, $iNow);
        clearstatcache();
        $aLate = $oReport->collect(bRequireScheduledBackup: true);
        self::assertSame('fail', $this->checkStatus($aLate, '96h/Database'));
        self::assertSame('fail', $this->checkStatus($aLate, 'Scheduled database backup'));
    }

    public function testTheNewestArchiveMustBeIntactEvenWhenAnEarlierCopyExists(): void
    {
        $sFolder = $this->sProjectRoot . '/_protected/data/backup/sql/';
        self::assertTrue(mkdir($sFolder));
        $sDump = $this->archiveContents();
        $sGzip = gzencode($sDump, 0);
        self::assertIsString($sGzip);
        $sOld = $sFolder . 'Periodic-database-update.2026-12-01.sql.gz';
        $sNew = $sFolder . 'Periodic-database-update.2026-12-05.sql.gz';
        file_put_contents($sOld, $sGzip);
        touch($sOld, 100);
        $sPartial = gzencode(substr($sDump, 0, -10));
        self::assertIsString($sPartial);
        $sDamaged = $sGzip;
        $sDamaged[9000] = 'y';
        foreach (['', 'invalid', $sPartial, substr($sGzip, 0, -1), $sDamaged, $sGzip . 'trailing data'] as $sBadCopy) {
            file_put_contents($sNew, $sBadCopy);
            touch($sNew, 120);
            clearstatcache();
            self::assertFalse(ScheduledBackup::isComplete($sFolder, 100, 125));
        }

        file_put_contents($sNew, $sGzip);
        touch($sNew, 130);
        clearstatcache();
        self::assertFalse(ScheduledBackup::isComplete($sFolder, 100, 125));
        unlink($sNew);
        self::assertTrue(symlink($sOld, $sNew));
        self::assertFalse(ScheduledBackup::isComplete($sFolder, 101, 125));
    }

    public function testJobStartsRespectTheScheduleWithoutChangingDelayFiles(): void
    {
        $this->writeConfig('production');
        $iNow = 1_800_000_000;
        $sDir = $this->sProjectRoot . '/_protected/app/system/core/assets/cron/_delay/';
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => '8.4.7',
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'a-unique-cron-secret'
            ],
            'null://null',
            $iNow
        );

        self::assertSame(
            ['24h/Birthday', '96h/BannedIp', '96h/Database', '96h/General'],
            $oReport->cronRunsToReview()
        );
        $aFirstRun = $oReport->collect();
        self::assertFalse(HealthReport::hasFailures($aFirstRun));
        self::assertSame('warning', $this->checkStatus($aFirstRun, '24h/Birthday'));
        self::assertSame([], glob($sDir . '*.txt'));

        $sTime = (string)($iNow - 49 * 3600);
        file_put_contents($sDir . 'birthday.txt', $sTime);
        file_put_contents($sDir . 'bannedip.txt', (string)($iNow - 193 * 3600));
        file_put_contents($sDir . 'general.txt', (string)($iNow - 193 * 3600 - 1));
        file_put_contents($sDir . 'database.txt', (string)($iNow + 1));
        $aChecks = $oReport->collect();
        self::assertSame('pass', $this->checkStatus($aChecks, '24h/Birthday'));
        self::assertSame('pass', $this->checkStatus($aChecks, '96h/BannedIp'));
        self::assertSame('warning', $this->checkStatus($aChecks, '96h/General'));
        self::assertSame('warning', $this->checkStatus($aChecks, '96h/Database'));
        self::assertFalse(HealthReport::hasFailures($aChecks));
        self::assertStringContainsString(gmdate('Y-m-d H:i:s', (int)$sTime), json_encode($aChecks, JSON_THROW_ON_ERROR));

        self::assertSame(['24h/Birthday', '96h/BannedIp', '96h/Database', '96h/General'], $oReport->cronRunsToReview());

        $aStrict = $oReport->collect(true);
        self::assertTrue(HealthReport::hasFailures($aStrict));
        self::assertSame('fail', $this->checkStatus($aStrict, '96h/General'));
        self::assertSame('fail', $this->checkStatus($aStrict, '96h/Database'));
        self::assertSame($sTime, file_get_contents($sDir . 'birthday.txt'));

        file_put_contents($sDir . 'general.txt', (string)$iNow);
        file_put_contents($sDir . 'database.txt', (string)$iNow);
        self::assertFalse(HealthReport::hasFailures($oReport->collect(true)));
    }

    public function testCompletionMustBelongToTheLatestRecentRun(): void
    {
        $this->writeConfig('production');
        $iNow = 1_800_000_000;
        $sDir = $this->sProjectRoot . '/_protected/app/system/core/assets/cron/_delay/';
        $oReport = new HealthReport($this->sProjectRoot, static fn (): array => [], 'null://null', $iNow);
        $sStart = (string)($iNow - 60);
        foreach (['birthday', 'bannedip', 'database', 'general'] as $sJob) {
            file_put_contents($sDir . $sJob . '.txt', $sStart);
            file_put_contents($sDir . $sJob . '.txt.done', $sStart);
        }
        $sBirthday = $sDir . 'birthday.txt';
        $sDone = $sBirthday . '.done';
        self::assertSame([], $oReport->cronRunsToReview());
        self::assertSame('pass', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));

        file_put_contents($sBirthday, (string)$iNow);
        self::assertSame('pass', $this->checkStatus($oReport->collect(true), '24h/Birthday'));
        self::assertSame(['24h/Birthday'], $oReport->cronRunsToReview());
        self::assertSame('fail', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));

        unlink($sDone);
        self::assertSame(['24h/Birthday'], $oReport->cronRunsToReview());
        self::assertSame('fail', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));
        self::assertTrue(symlink($sBirthday, $sDone));
        self::assertSame('fail', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));
        unlink($sDone);
        file_put_contents($sDone, (string)$iNow);
        self::assertSame([], $oReport->cronRunsToReview());
        self::assertSame('pass', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));

        $sOld = (string)($iNow - 50 * 3600);
        file_put_contents($sBirthday, $sOld);
        file_put_contents($sDone, $sOld);
        self::assertSame('fail', $this->checkStatus($oReport->collect(bRequireCompletedCron: true), '24h/Birthday'));
    }

    public function testInvalidMarkerIsNeverPrintedOrTreatedAsActivity(): void
    {
        $this->writeConfig('production');
        $sDir = $this->sProjectRoot . '/_protected/app/system/core/assets/cron/_delay/';
        $oReport = new HealthReport($this->sProjectRoot, static fn (): array => [], 'null://null', 1_800_000_000);
        foreach (['', '1800000000secret', '170000000000000', '0', '-1', "1800000000\n"] as $sValue) {
            file_put_contents($sDir . 'birthday.txt', $sValue);
            $aChecks = $oReport->collect(true);
            self::assertSame('fail', $this->checkStatus($aChecks, '24h/Birthday'));
            self::assertStringNotContainsString('1800000000secret', json_encode($aChecks, JSON_THROW_ON_ERROR));
        }
    }

    public function testRelocatedProtectedDirectoryUsesOnlyItsOwnJobMarkers(): void
    {
        $this->writeConfig('production');
        $sProtected = $this->sProjectRoot . '/private-site';
        self::assertTrue(rename($this->sProjectRoot . '/_protected', $sProtected));
        $sDir = $sProtected . '/app/system/core/assets/cron/_delay/';
        file_put_contents($sDir . 'birthday.txt', '1800000000');
        file_put_contents($sDir . 'custom.txt', 'unrelated-content');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [],
            'null://null',
            1_800_000_000,
            $sProtected
        );

        $aChecks = $oReport->collect();
        self::assertSame('pass', $this->checkStatus($aChecks, '24h/Birthday'));
        self::assertSame('warning', $this->checkStatus($aChecks, '96h/Database'));
        self::assertStringNotContainsString('unrelated-content', json_encode($aChecks, JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString($sProtected, json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public function testPhpSupportMatchesTheSupportedMinorSeries(): void
    {
        self::assertFalse(HealthReport::supportsPhp(80299));
        self::assertTrue(HealthReport::supportsPhp(80300));
        self::assertTrue(HealthReport::supportsPhp(80400));
        self::assertTrue(HealthReport::supportsPhp(80599));
        self::assertTrue(HealthReport::supportsPhp(80699));
        self::assertFalse(HealthReport::supportsPhp(80700));
    }

    #[DataProvider('databaseVersionProvider')]
    public function testMySqlCheckMatchesTheInstaller(string $sVersion, string $sExpectedStatus): void
    {
        $this->writeConfig('production');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => $sVersion,
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'a-unique-cron-secret'
            ]
        );

        self::assertSame($sExpectedStatus, $this->checkStatus($oReport->collect(), 'MySQL runtime'));
    }

    public static function databaseVersionProvider(): iterable
    {
        yield 'minimum supported MySQL' => ['8.0.0', 'pass'];
        yield 'packaged MySQL version' => ['8.4.7-0ubuntu0.24.04.2', 'pass'];
        yield 'older MySQL' => ['5.7.44', 'fail'];
        yield 'MariaDB version' => ['10.11.13-MariaDB', 'fail'];
        yield 'MariaDB compatibility version' => ['5.5.5-10.11.13-MariaDB', 'fail'];
    }

    public function testDashboardChecksWorkWithoutDatabaseOrApplicationConfiguration(): void
    {
        self::assertTrue(mkdir($this->sProjectRoot . '/_install'));
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): never => self::fail('The quick checks must not probe the database.')
        );

        $aChecks = $oReport->collectQuickChecks();

        self::assertCount(3, $aChecks);
        self::assertSame('pass', $this->checkStatus($aChecks, 'PHP runtime'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'Installer lockdown'));
        self::assertTrue(HealthReport::hasFailures($aChecks));
    }

    public function testMissingStartupFileIsReportedEvenWithWorkingDatabaseSettings(): void
    {
        $this->writeConfig('production');
        self::assertTrue(unlink($this->sProjectRoot . '/_constants.php'));

        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => '8.4.0',
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'configured'
            ]
        );

        $aChecks = $oReport->collect();

        self::assertSame('fail', $this->checkStatus($aChecks, 'Site configuration'));
        self::assertSame('pass', $this->checkStatus($aChecks, 'Database schema'));
        self::assertTrue(HealthReport::hasFailures($aChecks));
        self::assertFileDoesNotExist($this->sProjectRoot . '/_constants.php');
    }

    public function testMissingApplicationConfigSkipsDatabaseProbe(): void
    {
        $this->writeConfig('production');
        self::assertTrue(unlink($this->sProjectRoot . '/_protected/app/configs/config.ini'));
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): never => throw new \RuntimeException('Unexpected database probe')
        );

        $aChecks = $oReport->collect();

        self::assertSame('pass', $this->checkStatus($aChecks, 'Site configuration'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'Installation'));
        self::assertNotContains('Database connection', array_column($aChecks, 'name'));
        self::assertStringContainsString('config.ini', json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public function testDatabaseFailuresDoNotRevealConnectionDetails(): void
    {
        $this->writeConfig('production');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): never => throw new \RuntimeException('database-password')
        );

        $aChecks = $oReport->collect();

        self::assertSame('fail', $this->checkStatus($aChecks, 'Database connection'));
        self::assertStringNotContainsString('database-password', json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public function testUnsafeOrOutdatedInstallationIsReportedWithoutChangingIt(): void
    {
        $this->writeConfig('development');
        self::assertTrue(mkdir($this->sProjectRoot . '/_install'));
        self::assertTrue(touch($this->sProjectRoot . '/_protected/data/cache/old.cache', 1_700_000_000));

        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (array $aConfig): array => [
                'version' => '5.7.44',
                'schema' => '1.6.6',
                'cron_secret' => 'change_this_secret_cron_word_by_yours'
            ],
            '',
            1_800_000_000
        );

        $aChecks = $oReport->collect();

        self::assertSame('fail', $this->checkStatus($aChecks, 'Production mode'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'Installer lockdown'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'MySQL runtime'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'Database schema'));
        self::assertSame('fail', $this->checkStatus($aChecks, 'Cron configuration'));
        self::assertSame('warning', $this->checkStatus($aChecks, 'Cache age'));
        self::assertTrue(HealthReport::hasFailures($aChecks));
        self::assertFileExists($this->sProjectRoot . '/_protected/data/cache/old.cache');
    }

    private function archiveContents(): string
    {
        // Store enough uncompressed bytes to exercise several reads and the gzip trailer.
        return "-- Database Backup\n-- Private test data\n" . str_repeat('x', 25000) . "SET FOREIGN_KEY_CHECKS=1;\r\n";
    }

    private function writeConfig(string $sEnvironment): void
    {
        self::assertIsInt(file_put_contents(
            $this->sProjectRoot . '/_constants.php',
            '<?php throw new \\RuntimeException("Startup file executed");'
        ));

        $sConfig = <<<INI
[mode]
environment = $sEnvironment

[database]
hostname = "127.0.0.1"
username = "health"
password = "database-password"
name = "health"
prefix = "ph7_"
charset = "utf8mb4"
port = 3306
INI;
        self::assertIsInt(
            file_put_contents($this->sProjectRoot . '/_protected/app/configs/config.ini', $sConfig)
        );
    }

    private function checkStatus(array $aChecks, string $sName): string
    {
        foreach ($aChecks as $aCheck) {
            if ($aCheck['name'] === $sName) {
                return $aCheck['status'];
            }
        }

        self::fail('Health check not found: ' . $sName);
    }

    private function removeDirectory(string $sDirectory): void
    {
        if (!is_dir($sDirectory)) {
            return;
        }

        $oIterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($oIterator as $oItem) {
            $oItem->isDir() ? rmdir($oItem->getPathname()) : unlink($oItem->getPathname());
        }
        rmdir($sDirectory);
    }
}
