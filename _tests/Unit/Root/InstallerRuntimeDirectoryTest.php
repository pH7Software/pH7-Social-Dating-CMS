<?php

/**
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PHPUnit\Framework\TestCase;

final class InstallerRuntimeDirectoryTest extends TestCase
{
    public function testProbeChecksActualCreationAndPreservesExistingFiles(): void
    {
        $sRoot = sys_get_temp_dir() . '/ph7-runtime-probe-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($sRoot, 0700));
        define('PH7_ROOT_PUBLIC', $sRoot . '/');
        define('PH7_ROOT_INSTALL', $sRoot . '/install/');
        define('PH7_REQUIRED_SERVER_VERSION', '8.3.0');
        define('PH7_MAX_SERVER_VERSION', '8.6.0');

        try {
            require dirname(PH7_PATH_PROTECTED) . '/_install/requirements.php';

            $sCache = $sRoot . '/install/data/caches/smarty_compile';
            file_put_contents($sCache . '/existing.php', 'keep');
            self::assertTrue(can_write_runtime_directory($sCache));
            self::assertSame('keep', file_get_contents($sCache . '/existing.php'));
            self::assertSame(['.', '..', 'existing.php'], scandir($sCache));

            self::assertTrue(can_write_runtime_directory($sCache . '/new/nested'));
            self::assertSame(['.', '..'], scandir($sCache . '/new/nested'));
            self::assertFalse(can_write_runtime_directory($sCache . '/existing.php'));
            self::assertFalse(can_write_runtime_directory($sCache . '/existing.php/child'));

            chmod($sCache . '/new/nested', 0555);
            clearstatcache();
            if (!is_writable($sCache . '/new/nested')) {
                self::assertFalse(can_write_runtime_directory($sCache . '/new/nested'));
            }
        } finally {
            $this->removeDirectory($sRoot);
        }
    }

    private function removeDirectory(string $sDirectory): void
    {
        chmod($sDirectory, 0700);
        foreach (new \FilesystemIterator($sDirectory) as $oFile) {
            if ($oFile->isDir()) {
                $this->removeDirectory($oFile->getPathname());
            } else {
                unlink($oFile->getPathname());
            }
        }
        rmdir($sDirectory);
    }
}
