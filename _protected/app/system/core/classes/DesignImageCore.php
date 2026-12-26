<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

final class DesignImageCore
{
    private const SIZES = ['icon' => 512, 'cover' => 1600];

    public static function path(string $sKey, string $sHash, int $iSize = 0): string
    {
        if (!isset(self::SIZES[$sKey]) || ($iSize && ($sKey !== 'icon' || !in_array($iSize, [192, 180, 32], true)))
            || !preg_match('/^[a-f0-9]{64}$/D', $sHash)) {
            throw new \InvalidArgumentException('Invalid studio asset.');
        }

        return 'studio/' . $sKey . '-' . $sHash . ($iSize ? '-' . $iSize : '') . '.png';
    }

    public static function url(string $sKey, string $sHash, int $iSize = 0): string
    {
        return PH7_RELATIVE . PH7_DATA . PH7_SYS . self::path($sKey, $sHash, $iSize);
    }

    public static function store(string $sKey, string $sBytes, string $sDirectory): string
    {
        if (!isset(self::SIZES[$sKey]) || strlen($sBytes) > 2097152 || !function_exists('imagecreatefromstring')) {
            throw new \InvalidArgumentException(t('Choose a PNG or JPEG up to 2 MB. Image processing requires GD.'));
        }
        $aInfo = @getimagesizefromstring($sBytes);
        if (!$aInfo || !in_array($aInfo[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)
            || max($aInfo[0], $aInfo[1]) > 4096 || $aInfo[0] * $aInfo[1] > 6000000
            || min($aInfo[0], $aInfo[1]) < 64
        ) {
            throw new \InvalidArgumentException(t('Use a valid PNG or JPEG, at least 64 pixels per side, up to 4096 pixels and 6 megapixels.'));
        }
        if ($sKey === 'icon' && ($aInfo[0] !== $aInfo[1] || $aInfo[0] < 512)) {
            throw new \InvalidArgumentException(t('Use a square icon at least 512 pixels wide.'));
        }

        $oSource = @imagecreatefromstring($sBytes);
        if (!$oSource) {
            throw new \InvalidArgumentException(t('The image could not be decoded.'));
        }
        $sHash = bin2hex(random_bytes(32));
        $sFolder = $sDirectory . 'studio/';
        if (!is_dir($sFolder) && !@mkdir($sFolder, 0755) && !is_dir($sFolder)) {
            throw new \RuntimeException(t('Check write access to the public data directory.'));
        }
        $aFiles = [];
        try {
            foreach ($sKey === 'icon' ? [512, 192, 180, 32] : [min(1600, $aInfo[0])] as $iWidth) {
                $iHeight = max(1, (int)round($iWidth * $aInfo[1] / $aInfo[0]));
                $oImage = imagescale($oSource, $iWidth, $iHeight);
                $sPath = $sDirectory . self::path($sKey, $sHash, $iWidth === self::SIZES[$sKey] || $sKey === 'cover' ? 0 : $iWidth);
                $aFiles[] = $sPath;
                if (!$oImage || !imagesavealpha($oImage, true) || !imagepng($oImage, $sPath, 7) || !filesize($sPath)) {
                    throw new \RuntimeException(t('The image could not be saved. Check available storage.'));
                }
            }
        } catch (\Throwable $oError) {
            foreach ($aFiles as $sFile) {
                if (is_file($sFile)) {
                    unlink($sFile);
                }
            }

            throw $oError;
        }

        return $sHash;
    }
}
