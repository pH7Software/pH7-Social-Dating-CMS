<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Core / Class
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Http\Http;
use PH7\JustHttp\StatusCode;

final class ProtectedMediaCore
{
    private const MEDIA_DIRECTORIES = [
        'picture' => 'picture/img/',
        'video' => 'video/file/'
    ];

    private const MEDIA_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'flv' => 'video/x-flv'
    ];

    public static function getDirectory(string $sType, string $sUsername, int $iAlbumId): string
    {
        if (!isset(self::MEDIA_DIRECTORIES[$sType]) || !self::isSafePathSegment($sUsername) || $iAlbumId < 1) {
            throw new \InvalidArgumentException('Invalid protected media directory.');
        }

        return PH7_PATH_DATA . 'media' . PH7_DS . $sType . PH7_DS . $sUsername . PH7_DS . $iAlbumId . PH7_DS;
    }

    public static function getFilePath(string $sType, string $sUsername, int $iAlbumId, string $sFilename): string|false
    {
        if (!self::isSafeFileName($sFilename)) {
            return false;
        }

        $sProtectedDirectory = self::getDirectory($sType, $sUsername, $iAlbumId);
        $sLegacyDirectory = PH7_PATH_PUBLIC_DATA_SYS_MOD . self::MEDIA_DIRECTORIES[$sType] .
            $sUsername . PH7_DS . $iAlbumId . PH7_DS;

        $aDirectoryRoots = [
            [$sProtectedDirectory, PH7_PATH_DATA . 'media' . PH7_DS . $sType . PH7_DS],
            [$sLegacyDirectory, PH7_PATH_PUBLIC_DATA_SYS_MOD . self::MEDIA_DIRECTORIES[$sType]]
        ];
        foreach ($aDirectoryRoots as [$sDirectory, $sRootDirectory]) {
            $sPath = self::getContainedFilePath($sDirectory, $sRootDirectory, $sFilename);
            if ($sPath !== false) {
                return $sPath;
            }
        }

        return false;
    }

    public static function getPictureSourceFileName(string $sFilename): string|false
    {
        if (!preg_match('/\A([A-Za-z0-9._-]+)-(?:original|400|600|800|1000|1200)\.(jpe?g|png|gif|webp)\z/i', $sFilename, $aMatches)) {
            return false;
        }

        return $aMatches[1] . '-original.' . $aMatches[2];
    }

    public static function getVideoSourceFileName(string $sFilename): string|false
    {
        if (preg_match('/\A([A-Za-z0-9._-]+)\.(?:webm|mp4|flv)\z/i', $sFilename, $aMatches)) {
            return $aMatches[1];
        }

        if (preg_match('/\A([A-Za-z0-9._-]+)(?:-[1-4])?\.jpg\z/i', $sFilename, $aMatches)) {
            return $aMatches[1];
        }

        return false;
    }

    public static function serve(string $sPath): never
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            Http::setHeadersByCode(StatusCode::METHOD_NOT_ALLOWED);
            header('Allow: GET, HEAD');
            exit;
        }

        $sExtension = strtolower(pathinfo($sPath, PATHINFO_EXTENSION));
        $sMimeType = self::MEDIA_TYPES[$sExtension] ?? null;

        if ($sMimeType === null || !is_readable($sPath)) {
            Http::setHeadersByCode(StatusCode::NOT_FOUND);
            exit;
        }

        $iFileSize = filesize($sPath);
        if ($iFileSize === false) {
            Http::setHeadersByCode(StatusCode::NOT_FOUND);
            exit;
        }

        $iStart = 0;
        $iEnd = $iFileSize - 1;
        $iResponseCode = StatusCode::OK;
        $sRange = $_SERVER['HTTP_RANGE'] ?? null;

        if (is_string($sRange)) {
            if (!preg_match('/\Abytes=(\d*)-(\d*)\z/', $sRange, $aRange) || $iFileSize === 0) {
                self::rejectRange($iFileSize);
            }

            if ($aRange[1] === '') {
                $iSuffixLength = (int)$aRange[2];
                if ($iSuffixLength < 1) {
                    self::rejectRange($iFileSize);
                }
                $iStart = max(0, $iFileSize - $iSuffixLength);
            } else {
                $iStart = (int)$aRange[1];
                if ($aRange[2] !== '') {
                    $iEnd = (int)$aRange[2];
                }
            }

            if ($iStart >= $iFileSize || $iEnd < $iStart) {
                self::rejectRange($iFileSize);
            }
            $iEnd = min($iEnd, $iFileSize - 1);
            $iResponseCode = StatusCode::PARTIAL_CONTENT;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        Http::setHeadersByCode($iResponseCode);
        header('Content-Type: ' . $sMimeType);
        header('Content-Length: ' . ($iEnd - $iStart + 1));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        if ($iResponseCode === StatusCode::PARTIAL_CONTENT) {
            header('Content-Range: bytes ' . $iStart . '-' . $iEnd . '/' . $iFileSize);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            exit;
        }

        $rFile = fopen($sPath, 'rb');
        if ($rFile === false || fseek($rFile, $iStart) !== 0) {
            if (is_resource($rFile)) {
                fclose($rFile);
            }

            Http::setHeadersByCode(StatusCode::NOT_FOUND);
            exit;
        }

        $iRemaining = $iEnd - $iStart + 1;
        while ($iRemaining > 0 && !feof($rFile)) {
            $sChunk = fread($rFile, min(1024 * 1024, $iRemaining));
            if ($sChunk === false || $sChunk === '') {
                break;
            }

            echo $sChunk;
            $iRemaining -= strlen($sChunk);
            flush();
        }

        fclose($rFile);
        exit;
    }

    private static function isSafePathSegment(string $sValue): bool
    {
        return (bool)preg_match('/\A[A-Za-z0-9_-]+\z/', $sValue);
    }

    private static function isSafeFileName(string $sFilename): bool
    {
        return (bool)preg_match('/\A[A-Za-z0-9._-]+\.(?:jpe?g|png|gif|webp|mp4|webm|flv)\z/i', $sFilename);
    }

    private static function getContainedFilePath(string $sDirectory, string $sRootDirectory, string $sFilename): string|false
    {
        $sRealDirectory = realpath($sDirectory);
        $sRealRootDirectory = realpath($sRootDirectory);
        $sRealPath = realpath($sDirectory . $sFilename);

        if (
            $sRealDirectory === false
            || $sRealRootDirectory === false
            || $sRealPath === false
            || !is_file($sRealPath)
            || !str_starts_with($sRealDirectory, $sRealRootDirectory . PH7_DS)
            || !str_starts_with($sRealPath, $sRealDirectory . PH7_DS)
        ) {
            return false;
        }

        return $sRealPath;
    }

    private static function rejectRange(int $iFileSize): never
    {
        Http::setHeadersByCode(StatusCode::REQUESTED_RANGE_NOT_SATISFIABLE);
        header('Content-Range: bytes */' . $iFileSize);
        exit;
    }
}
