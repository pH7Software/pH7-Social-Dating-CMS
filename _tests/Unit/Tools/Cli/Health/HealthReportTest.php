<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Tools\Cli\Health;

use PH7\Cli\Health\HealthReport;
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
    public function testEmailTransportReportsWhatThisProcessCanLoad(string $sDsn, string $sExpectedStatus): void
    {
        $this->writeConfig('production');
        $oReport = new HealthReport(
            $this->sProjectRoot,
            static fn (): array => [
                'version' => '8.4.7',
                'schema' => HealthReport::CURRENT_SCHEMA_VERSION,
                'cron_secret' => 'a-unique-cron-secret'
            ],
            $sDsn
        );

        $aChecks = $oReport->collect();

        self::assertSame($sExpectedStatus, $this->checkStatus($aChecks, 'Email transport'));
        self::assertSame($sExpectedStatus === 'fail', HealthReport::hasFailures($aChecks));
        self::assertStringNotContainsString('private.test', json_encode($aChecks, JSON_THROW_ON_ERROR));
    }

    public static function emailTransportProvider(): iterable
    {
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

    public function testPhpSupportMatchesTheSupportedMinorSeries(): void
    {
        self::assertFalse(HealthReport::supportsPhp(80299));
        self::assertTrue(HealthReport::supportsPhp(80300));
        self::assertTrue(HealthReport::supportsPhp(80400));
        self::assertTrue(HealthReport::supportsPhp(80599));
        self::assertFalse(HealthReport::supportsPhp(80600));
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
