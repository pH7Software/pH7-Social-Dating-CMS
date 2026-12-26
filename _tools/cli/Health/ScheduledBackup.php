<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Cli\Health;

final class ScheduledBackup
{
    private const SQL_END = "SET FOREIGN_KEY_CHECKS=1;\r\n";
    private const CHUNK_BYTES = 8192;

    /** The filename date follows the site's locale. Compare filesystem times instead. */
    public static function isComplete(string $sDirectory, int $iStartedAt, int $iNow): bool
    {
        if (is_link($sDirectory) || !is_dir($sDirectory) || !extension_loaded('zlib')) {
            return false;
        }

        $sLatest = null;
        $iLatest = $iStartedAt;
        try {
            /** @var \SplFileInfo $oFile */
            foreach (new \FilesystemIterator($sDirectory) as $oFile) {
                if (!preg_match('/\APeriodic-database-update\..+\.sql\.gz\z/', $oFile->getFilename())
                    || $oFile->isLink() || !$oFile->isFile()) {
                    continue;
                }

                $iModified = $oFile->getMTime();
                if ($iModified >= $iLatest) {
                    $iLatest = $iModified;
                    $sLatest = $oFile->getPathname();
                }
            }
        } catch (\RuntimeException) {
            return false;
        }

        return $sLatest !== null && $iLatest <= $iNow && self::verifyArchive($sLatest);
    }

    /** Read a single gzip stream without materialising a second database dump. */
    private static function verifyArchive(string $sPath): bool
    {
        $rFile = @fopen($sPath, 'rb');
        if ($rFile === false) {
            return false;
        }

        try {
            $oStream = inflate_init(ZLIB_ENCODING_GZIP);
            if ($oStream === false) {
                return false;
            }

            $sTail = '';
            $iRead = 0;
            while (($sChunk = @fread($rFile, self::CHUNK_BYTES)) !== false && $sChunk !== '') {
                $sSql = @inflate_add($oStream, $sChunk, ZLIB_NO_FLUSH);
                if ($sSql === false || ($iRead === 0 && !str_starts_with($sSql, "-- Database Backup\n"))) {
                    return false;
                }

                $iRead += strlen($sChunk);
                $sTail = substr($sTail . $sSql, -strlen(self::SQL_END));
                if (inflate_get_status($oStream) === ZLIB_STREAM_END) {
                    return $sTail === self::SQL_END
                        && inflate_get_read_len($oStream) === $iRead
                        && @fread($rFile, 1) === '';
                }
            }

            return false;
        } finally {
            fclose($rFile);
        }
    }
}
