<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Cli\Health;

use Symfony\Component\Mailer\Transport;

final class HealthReport
{
    public const CURRENT_SCHEMA_VERSION = '1.6.7';

    private const MINIMUM_PHP_VERSION_ID = 80300;
    private const EXCLUDED_PHP_VERSION_ID = 80700;
    private const SUPPORTED_PHP_SERIES = '8.3–8.6';
    private const REQUIRED_MYSQL_VERSION = '8.0.0';
    private const DEFAULT_CRON_SECRET = 'change_this_secret_cron_word_by_yours';
    private const STALE_CACHE_SECONDS = 30 * 86400;
    private const CRON_INTERVAL_HOURS = ['Birthday' => 24, 'BannedIp' => 96, 'Database' => 96, 'General' => 96];
    private const REQUIRED_EXTENSIONS = [
        'curl',
        'dom',
        'exif',
        'fileinfo',
        'gd',
        'hash',
        'iconv',
        'json',
        'mbstring',
        'openssl',
        'pdo_mysql',
        'simplexml',
        'xml',
        'xmlwriter',
        'zip',
        'zlib'
    ];

    private readonly \Closure $oDatabaseProbe;
    private readonly string $sMailerDsn;
    private readonly int $iNow;
    private readonly string $sProtectedRoot;

    public function __construct(
        private readonly string $sProjectRoot,
        ?\Closure $oDatabaseProbe = null,
        ?string $sMailerDsn = null,
        ?int $iNow = null,
        ?string $sProtectedRoot = null,
        private readonly ?\Closure $oTranslate = null,
        private readonly ?string $sSendmailPath = null
    ) {
        $this->oDatabaseProbe = $oDatabaseProbe ?? $this->probeDatabase(...);
        $this->sMailerDsn = $sMailerDsn ?? (string)getenv('PH7_MAILER_DSN');
        $this->iNow = $iNow ?? time();
        $this->sProtectedRoot = rtrim($sProtectedRoot ?? $this->path('_protected'), '/\\');
    }

    public static function supportsPhp(int $iVersionId): bool
    {
        return $iVersionId >= self::MINIMUM_PHP_VERSION_ID && $iVersionId < self::EXCLUDED_PHP_VERSION_ID;
    }

    /** Run only the cheap checks used by the dashboard. */
    public function collectQuickChecks(): array
    {
        $aChecks = [];
        $this->addCheck(
            $aChecks,
            'PHP runtime',
            self::supportsPhp(PHP_VERSION_ID),
            'Running PHP %0%. Supported PHP series: %1%.',
            PHP_VERSION,
            self::SUPPORTED_PHP_SERIES
        );

        $aMissingExtensions = array_values(
            array_filter(self::REQUIRED_EXTENSIONS, static fn (string $sExtension): bool => !extension_loaded($sExtension))
        );
        $this->addCheck(
            $aChecks,
            'PHP extensions',
            $aMissingExtensions === [],
            $aMissingExtensions === []
                ? 'All required extensions are loaded.'
                : 'Missing extensions: %0%.',
            implode(', ', $aMissingExtensions)
        );

        $bInstallerExists = is_dir($this->path('_install'));
        $this->addCheck(
            $aChecks,
            'Installer lockdown',
            !$bInstallerExists,
            $bInstallerExists
                ? 'Remove the _install directory before production use.'
                : 'The installer directory is absent.'
        );

        return $aChecks;
    }

    public function collect(
        bool $bRequireRecentCron = false,
        bool $bRequireScheduledBackup = false,
        bool $bRequireCompletedCron = false
    ): array {
        $aChecks = $this->collectQuickChecks();
        $sStartupPath = $this->path('_constants.php');
        $bStartupReadable = is_file($sStartupPath) && is_readable($sStartupPath);
        $this->addCheck(
            $aChecks,
            'Site configuration',
            $bStartupReadable,
            $bStartupReadable
                ? 'This PHP process can read _constants.php.'
                : 'Check access to _constants.php in the site root. Restore a missing file from the matching backup.'
        );

        $sConfigPath = $this->sProtectedRoot . '/app/configs/config.ini';
        $aConfig = is_file($sConfigPath)
            ? @parse_ini_file($sConfigPath, true, INI_SCANNER_TYPED)
            : false;
        if (!is_array($aConfig)) {
            $aChecks[] = $this->check(
                'Installation',
                'fail',
                'Check app/configs/config.ini in the protected folder. Verify its location, read access and INI syntax.'
            );

            return $aChecks;
        }

        $sEnvironment = (string)($aConfig['mode']['environment'] ?? 'unknown');
        $this->addCheck(
            $aChecks,
            'Production mode',
            $sEnvironment === 'production',
            'Configured environment: %0%.',
            $sEnvironment
        );

        $aUnwritablePaths = [];
        foreach ($this->runtimePaths() as $sLabel => $sPath) {
            if (!is_dir($sPath) || !is_writable($sPath)) {
                $aUnwritablePaths[] = $this->text($sLabel);
            }
        }
        $this->addCheck(
            $aChecks,
            'Runtime paths',
            $aUnwritablePaths === [],
            $aUnwritablePaths === []
                ? 'Required runtime directories are writable by this PHP process.'
                : 'Missing or not writable by this PHP process: %0%.',
            implode(', ', $aUnwritablePaths)
        );

        try {
            $aDatabase = ($this->oDatabaseProbe)($aConfig);
            $sDatabaseVersion = (string)($aDatabase['version'] ?? '');
            $sComparableVersion = $this->normaliseVersion($sDatabaseVersion);
            $this->addCheck(
                $aChecks,
                'MySQL runtime',
                stripos($sDatabaseVersion, 'mariadb') === false
                    && $sComparableVersion !== ''
                    && version_compare($sComparableVersion, self::REQUIRED_MYSQL_VERSION, '>='),
                'Database server %0%. Requires MySQL %1% or newer.',
                $sDatabaseVersion,
                self::REQUIRED_MYSQL_VERSION
            );

            $sSchemaVersion = (string)($aDatabase['schema'] ?? '');
            $this->addCheck(
                $aChecks,
                'Database schema',
                $sSchemaVersion === self::CURRENT_SCHEMA_VERSION,
                'Installed schema: %0%. Required schema: %1%.',
                $sSchemaVersion ?: $this->text('unknown'),
                self::CURRENT_SCHEMA_VERSION
            );

            $sCronSecret = (string)($aDatabase['cron_secret'] ?? '');
            $bCronConfigured = $sCronSecret !== '' && !hash_equals(self::DEFAULT_CRON_SECRET, $sCronSecret);
            $this->addCheck(
                $aChecks,
                'Cron configuration',
                $bCronConfigured,
                $bCronConfigured
                    ? 'A non-default cron secret is configured; verify scheduler execution externally.'
                    : 'Replace the default cron secret and configure the documented scheduled jobs.'
            );
        } catch (\Throwable) {
            $aChecks[] = $this->check(
                'Database connection',
                'fail',
                'Could not inspect the configured database. Check its connection settings and read permissions.'
            );
        }

        $aChecks[] = $this->checkEmailTransport();

        return [
            ...$aChecks,
            ...$this->collectCronStarts($bRequireRecentCron, $bRequireScheduledBackup, $bRequireCompletedCron),
            $this->checkCacheAge()
        ];
    }

    /**
     * Check local start and finish markers without running the full health report.
     *
     * @return list<string>
     */
    public function cronRunsToReview(): array
    {
        $aJobs = [];
        foreach ($this->collectCronStarts(false, bRequireCompletedCron: true) as $aCheck) {
            if ($aCheck['status'] !== 'pass') {
                $aJobs[] = $aCheck['name'];
            }
        }

        return $aJobs;
    }

    /** Check the mail configuration without sending a message or querying the database. */
    public function emailNeedsReview(): bool
    {
        return $this->checkEmailTransport()['status'] !== 'pass';
    }

    public static function hasFailures(array $aChecks): bool
    {
        foreach ($aChecks as $aCheck) {
            if (($aCheck['status'] ?? '') === 'fail') {
                return true;
            }
        }

        return false;
    }

    private function checkEmailTransport(): array
    {
        $sDsn = trim($this->sMailerDsn);
        if ($sDsn === '') {
            return $this->checkLocalMail();
        }

        try {
            // Inspect the same transport as Mail::send(), including nested failover routes.
            $oTransport = Transport::fromDsn($sDsn);
            $bDiscardsMail = str_contains((string)$oTransport, 'null://');
        } catch (\Throwable) {
            // Parser errors can contain connection details. Never include them in a report.
            return $this->check(
                'Email transport',
                'fail',
                'Check the provider and URL in PH7_MAILER_DSN. This PHP process cannot load it and will not fall back to server mail.'
            );
        }

        if ($bDiscardsMail) {
            return $this->check(
                'Email transport',
                'warning',
                'PH7_MAILER_DSN includes a test transport that discards email. Remove it before launch.'
            );
        }

        return $this->check(
            'Email transport',
            'pass',
            'PH7_MAILER_DSN loaded. Check that a test registration email reaches your inbox.'
        );
    }

    private function checkLocalMail(): array
    {
        $sCommand = trim($this->sSendmailPath ?? (string)ini_get('sendmail_path'));
        if ($sCommand === '') {
            return $this->check(
                'Email transport',
                'fail',
                'Configure PH7_MAILER_DSN or a working server sendmail transport.'
            );
        }

        // Inspect only a simple absolute path. Never run the command or expose its arguments.
        $sProgram = substr($sCommand, 0, strcspn($sCommand, " \t\r\n"));
        if (!str_starts_with($sProgram, '/') || !@is_file($sProgram) || !@is_executable($sProgram)) {
            return $this->check(
                'Email transport',
                'warning',
                'PHP lists a mail command that this process could not verify. Check sendmail_path or configure PH7_MAILER_DSN.'
            );
        }

        return $this->check(
            'Email transport',
            'pass',
            'The local mail command is executable. Check that a test registration email reaches your inbox.'
        );
    }

    private function probeDatabase(array $aConfig): array
    {
        $aDatabase = $aConfig['database'] ?? [];
        $sPrefix = (string)($aDatabase['prefix'] ?? '');
        if (preg_match('/^[A-Za-z0-9_]+$/D', $sPrefix) !== 1) {
            throw new \RuntimeException('The configured table prefix is invalid.');
        }

        $oDatabase = new \PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                (string)($aDatabase['hostname'] ?? ''),
                (int)($aDatabase['port'] ?? 3306),
                (string)($aDatabase['name'] ?? ''),
                (string)($aDatabase['charset'] ?? 'utf8mb4')
            ),
            (string)($aDatabase['username'] ?? ''),
            (string)($aDatabase['password'] ?? ''),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );

        $sVersion = (string)$oDatabase->query('SELECT VERSION()')->fetchColumn();
        $sSchema = (string)$oDatabase->query(
            sprintf(
                "SELECT version FROM %smodules WHERE vendorName = 'pH7Builder' AND moduleName = 'SQL System Schema' LIMIT 1",
                $sPrefix
            )
        )->fetchColumn();
        $sCronSecret = (string)$oDatabase->query(
            sprintf("SELECT settingValue FROM %ssettings WHERE settingName = 'cronSecurityHash' LIMIT 1", $sPrefix)
        )->fetchColumn();

        return ['version' => $sVersion, 'schema' => $sSchema, 'cron_secret' => $sCronSecret];
    }

    private function runtimePaths(): array
    {
        return [
            'public data' => $this->path('data'),
            'cache' => $this->sProtectedRoot . '/data/cache',
            'logs' => $this->sProtectedRoot . '/data/log',
            'temporary data' => $this->sProtectedRoot . '/data/tmp',
            'backups' => $this->sProtectedRoot . '/data/backup'
        ];
    }

    /** @return list<array{name: string, status: string, detail: string}> */
    private function collectCronStarts(
        bool $bRequireRecentCron,
        bool $bRequireScheduledBackup = false,
        bool $bRequireCompletedCron = false
    ): array {
        $aChecks = [];
        foreach (self::CRON_INTERVAL_HOURS as $sJob => $iHours) {
            $bCheckArchive = $bRequireScheduledBackup && $sJob === 'Database';
            $iStartedAt = $this->readCronMarker($sJob);
            $bRequired = $bRequireRecentCron || $bCheckArchive || $bRequireCompletedCron;
            $aStart = $this->checkCronStart($sJob, $iHours, $bRequired, $iStartedAt);
            $aChecks[] = $bRequireCompletedCron && $iStartedAt !== null && $aStart['status'] === 'pass'
                ? $this->checkCronCompletion($sJob, $aStart['name'], $iStartedAt)
                : $aStart;
            if ($bCheckArchive) {
                $aChecks[] = $this->checkScheduledBackup($aStart['status'] === 'pass' ? $iStartedAt : null);
            }
        }

        return $aChecks;
    }

    private function readCronMarker(string $sJob, string $sSuffix = '.txt'): ?int
    {
        $sFile = $this->sProtectedRoot . '/app/system/core/assets/cron/_delay/' . strtolower($sJob) . $sSuffix;
        $sStart = !is_link($sFile) && is_file($sFile) ? @file_get_contents($sFile, false, null, 0, 12) : false;

        return $sStart !== false && preg_match('/\A[1-9][0-9]{0,10}\z/', $sStart) ? (int)$sStart : null;
    }

    /** @return array{name: string, status: string, detail: string} */
    private function checkCronCompletion(string $sJob, string $sName, int $iStartedAt): array
    {
        $bFinished = $this->readCronMarker($sJob, '.txt.done') === $iStartedAt;

        return $this->check(
            $sName,
            $bFinished ? 'pass' : 'fail',
            $bFinished
                ? 'Last start: %0% UTC. The job reached the end. Verify the result separately.'
                : 'Last start: %0% UTC. No finish recorded for this run. Check for a running job, errors or missing write permissions.',
            gmdate('Y-m-d H:i:s', $iStartedAt)
        );
    }

    /** @return array{name: string, status: string, detail: string} */
    private function checkScheduledBackup(?int $iStartedAt): array
    {
        $sName = 'Scheduled database backup';
        if ($iStartedAt === null) {
            return $this->check($sName, 'fail', 'Check the database job start time before verifying its archive.');
        }

        $sDirectory = $this->sProtectedRoot . '/data/backup/sql';
        if (!ScheduledBackup::isComplete($sDirectory, $iStartedAt, $this->iNow)) {
            return $this->check(
                $sName,
                'fail',
                'No complete local archive since the last database start. Check option=backup, free space and the job log.'
            );
        }

        return $this->check(
            $sName,
            'pass',
            'A recent local database archive passed the gzip check. Test a restore separately.'
        );
    }

    /**
     * The scheduler writes its delay marker before the job body runs.
     *
     * @return array{name: string, status: string, detail: string}
     */
    private function checkCronStart(string $sJob, int $iHours, bool $bRequired, ?int $iStartedAt): array
    {
        $sName = $iHours . 'h/' . $sJob;
        $sProblem = $bRequired ? 'fail' : 'warning';
        if ($iStartedAt === null) {
            return $this->check($sName, $sProblem, 'No readable start time. Check the schedule and delay directory permissions.');
        }

        $iAge = $this->iNow - $iStartedAt;
        if ($iAge < 0) {
            return $this->check($sName, $sProblem, 'The recorded start is in the future. Check the server clock.');
        }

        // Allow one missed interval and an hour for daylight saving changes.
        $iLimitHours = 2 * $iHours + 1;
        $sStartedAt = gmdate('Y-m-d H:i:s', $iStartedAt);
        if ($iAge > $iLimitHours * 3600) {
            return $this->check(
                $sName,
                $sProblem,
                'Last start: %0% UTC. Over %1% hours ago. Check the scheduler and HTTP logs.',
                $sStartedAt,
                (string)$iLimitHours
            );
        }

        return $this->check(
            $sName,
            'pass',
            'Last start: %0% UTC. Check the job log to confirm completion.',
            $sStartedAt
        );
    }

    private function checkCacheAge(): array
    {
        try {
            $oIterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->sProtectedRoot . '/data/cache', \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($oIterator as $oFile) {
                if ($oFile->isFile() && ($this->iNow - $oFile->getMTime()) > self::STALE_CACHE_SECONDS) {
                    return $this->check(
                        'Cache age',
                        'warning',
                        'Cache files older than 30 days exist. Review and clear caches after deployment.'
                    );
                }
            }
        } catch (\RuntimeException) {
            return $this->check('Cache age', 'warning', 'Could not inspect the cache directory. Check its permissions.');
        }

        return $this->check('Cache age', 'pass', 'No cache file older than 30 days was found.');
    }

    private function normaliseVersion(string $sVersion): string
    {
        return preg_match('/\d+(?:\.\d+){1,2}/', $sVersion, $aMatches) === 1 ? $aMatches[0] : '';
    }

    private function addCheck(array &$aChecks, string $sName, bool $bPassed, string $sDetail, string ...$aValues): void
    {
        $aChecks[] = $this->check($sName, $bPassed ? 'pass' : 'fail', $sDetail, ...$aValues);
    }

    /** @return array{name: string, status: string, detail: string} */
    private function check(string $sName, string $sStatus, string $sDetail, string ...$aValues): array
    {
        return [
            'name' => $this->text($sName),
            'status' => $sStatus,
            'detail' => $this->text($sDetail, ...$aValues)
        ];
    }

    private function text(string $sMessage, string ...$aValues): string
    {
        if ($this->oTranslate !== null) {
            return ($this->oTranslate)($sMessage, ...$aValues);
        }

        $aReplacements = [];
        foreach ($aValues as $iIndex => $sValue) {
            $aReplacements['%' . $iIndex . '%'] = $sValue;
        }

        return strtr($sMessage, $aReplacements);
    }

    private function path(string $sRelativePath): string
    {
        return rtrim($this->sProjectRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sRelativePath);
    }
}
