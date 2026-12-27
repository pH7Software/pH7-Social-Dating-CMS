<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Framework / Mvc / Model / Engine / Util
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Framework\Mvc\Model\Engine\Util;

use FilesystemIterator;
use PH7\Framework\Mvc\Model\Engine\Util\Backup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;

final class BackupTest extends TestCase
{
    private string $sFolder;

    protected function setUp(): void
    {
        $this->sFolder = sys_get_temp_dir() . '/ph7-dump-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->sFolder, 0700));
    }

    protected function tearDown(): void
    {
        foreach (new FilesystemIterator($this->sFolder) as $oEntry) {
            if ($oEntry->isDir() && !$oEntry->isLink()) {
                rmdir($oEntry->getPathname());
            } else {
                unlink($oEntry->getPathname());
            }
        }
        rmdir($this->sFolder);
    }

    public static function serverFormats(): array
    {
        return [['save', 'sql'], ['saveArchive', 'sql.gz']];
    }

    #[DataProvider('serverFormats')]
    public function testServerBackupReplacesThePreviousCopyWithTheWholeDump(string $sMethod, string $sExtension): void
    {
        $sPath = $this->sFolder . '/daily.' . $sExtension;
        $sSql = str_repeat("INSERT INTO sample VALUES ('Łódź', '雪');\r\n", 4096);
        file_put_contents($sPath, 'previous');
        $oBackup = new Backup($sPath);
        (new ReflectionProperty(Backup::class, 'sSql'))->setValue($oBackup, $sSql);
        $oBackup->$sMethod();

        $sFile = file_get_contents($sPath);
        self::assertIsString($sFile);
        self::assertSame($sSql, $sExtension === 'sql' ? $sFile : gzdecode($sFile));
        self::assertCount(1, new FilesystemIterator($this->sFolder));
    }

    #[DataProvider('serverFormats')]
    public function testMissingDumpCannotTruncateTheLastBackup(string $sMethod, string $sExtension): void
    {
        $sPath = $this->sFolder . '/daily.' . $sExtension;
        file_put_contents($sPath, 'last complete backup');
        try {
            (new Backup($sPath))->$sMethod();
            self::fail('A missing dump was reported as saved.');
        } catch (RuntimeException) {
            self::assertSame('last complete backup', file_get_contents($sPath));
            self::assertCount(1, new FilesystemIterator($this->sFolder));
        }
    }

    #[DataProvider('serverFormats')]
    public function testFailedPublicationRemovesTemporaryFiles(string $sMethod, string $sExtension): void
    {
        $sPath = $this->sFolder . '/daily.' . $sExtension;
        self::assertTrue(mkdir($sPath));
        $oBackup = new Backup($sPath);
        (new ReflectionProperty(Backup::class, 'sSql'))->setValue($oBackup, 'SELECT 1;');

        try {
            $oBackup->$sMethod();
            self::fail('An unavailable destination was reported as saved.');
        } catch (RuntimeException) {
            self::assertDirectoryExists($sPath);
            self::assertCount(1, new FilesystemIterator($this->sFolder));
        }
    }

    public function testInsertSerializationPreservesValuesAndQuotesIdentifiers(): void
    {
        $oMethod = new ReflectionMethod(Backup::class, 'buildInsertStatement');
        $cQuote = static fn(string $sValue): string => "'" . str_replace("'", "''", $sValue) . "'";

        $sStatement = $oMethod->invoke(
            null,
            'Order Details',
            [
                'select' => "O'Reilly",
                'DisplayName' => null,
                'Mixed`Identifier' => 'Active'
            ],
            $cQuote
        );

        $this->assertSame(
            "INSERT INTO `Order Details` (`select`, `DisplayName`, `Mixed``Identifier`) " .
            "VALUES ('O''Reilly', NULL, 'Active');\n",
            $sStatement
        );
    }
}
