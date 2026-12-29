<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

final class DesignPaletteCore
{
    private const INK = '#101018';
    private const WHITE = '#ffffff';

    public static function luminance(string $sColor): float
    {
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $sColor)) {
            throw new \InvalidArgumentException('Expected #RRGGBB.');
        }

        $fLuminance = 0.0;
        foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $iOffset => $fWeight) {
            $fValue = hexdec(substr($sColor, $iOffset, 2)) / 255;
            $fLuminance += $fWeight * ($fValue <= 0.04045 ? $fValue / 12.92 : (($fValue + 0.055) / 1.055) ** 2.4);
        }

        return $fLuminance;
    }

    public static function contrast(string $sFirst, string $sSecond): float
    {
        return self::ratio(self::luminance($sFirst), self::luminance($sSecond));
    }

    /** Find the first passing sRGB step, retaining the original hue where possible. */
    public static function readable(string $sColor, array $aSurfaces, float $fTarget = 4.5): string
    {
        $aLight = array_map(self::luminance(...), $aSurfaces);
        // Near mid-grey the resting state may allow either endpoint, but hover may require white.
        $sEnd = min($aLight) > 0.179 ? '#000000' : self::WHITE;
        for ($iStep = 0; $iStep <= 100; ++$iStep) {
            $sCandidate = self::mix($sColor, $sEnd, $iStep);
            $fCandidate = self::luminance($sCandidate);
            foreach ($aLight as $fSurface) {
                if (self::ratio($fCandidate, $fSurface) < $fTarget) {
                    continue 2;
                }
            }

            return $sCandidate;
        }

        throw new \InvalidArgumentException('No common foreground.');
    }

    /** Keep the selected background, including light brand colours on an existing homepage. */
    public static function buttonColours(string $sButton, string $sLabel, string $sHover): array
    {
        if (self::contrast($sLabel, $sButton) < 4.5 || self::contrast($sLabel, $sHover) < 4.5) {
            // Opposite backgrounds may have no common label. Prioritise the resting state.
            $sLabel = self::readable($sLabel, [$sButton]);
            $sHover = self::readable($sHover, [$sLabel]);
        }

        return ['button' => $sButton, 'label' => $sLabel, 'hover' => $sHover];
    }

    /** @return array<string,string> */
    public static function tokens(array $aDesign, bool $bDark): array
    {
        $sBrand = $aDesign['primary'];
        $sAccent = $aDesign['secondary'] ?: $sBrand;
        $sPaper = $bDark ? self::INK : self::WHITE;
        $sInk = $bDark ? self::WHITE : self::INK;
        // A shared foreground must work on both surfaces and the theme paper in each mode.
        $sPage = empty($aDesign['page'])
            ? self::mix($sPaper, $sBrand, $bDark ? 9 : 5)
            : self::readable($aDesign['page'], [$sInk]);
        $sCard = empty($aDesign['card'])
            ? self::mix($sPaper, $sBrand, $bDark ? 15 : 0)
            : self::readable($aDesign['card'], [$sInk]);
        $aSurfaces = [$sPaper, $sPage, $sCard];
        $sText = self::readable(($aDesign['ink'] ?? '') ?: $sInk, $aSurfaces);
        $sLink = self::readable(($aDesign['link'] ?? '') ?: $sBrand, $aSurfaces);
        $sButton = self::readable($aDesign['button'] ?: $sBrand, $aSurfaces);
        $sHover = self::readable(($aDesign['hover'] ?? '') ?: self::mix($sButton, $sInk, 18), $aSurfaces);
        $sLabel = self::readable($aDesign['label'] ?: $sPaper, [$sButton, $sHover]);
        $sSecondary = self::readable($sAccent, $aSurfaces);

        return [
            'brand' => $sBrand, 'primary' => $sButton, 'primary-dark' => $sHover,
            'primary-soft' => $sPage, 'accent' => $sSecondary, 'bg' => $sPage,
            'surface' => $sCard, 'text' => $sText, 'link' => $sLink,
            'link-hover' => self::readable(self::mix($sLink, $sInk, 22), $aSurfaces),
            'text-muted' => self::readable(self::mix($sText, $sCard, 50), $aSurfaces),
            'border' => self::readable(self::mix($sInk, $sCard, 66), $aSurfaces, 3.0),
            'on-primary' => $sLabel, 'focus' => $sSecondary,
            'disabled' => self::readable(self::mix($sInk, $sCard, 47), $aSurfaces),
            'success' => self::readable('#167449', $aSurfaces),
            'warning' => self::readable('#945400', $aSurfaces),
            'error' => self::readable('#b0273b', $aSurfaces), 'error-bg' => $sCard,
        ];
    }

    private static function ratio(float $fFirst, float $fSecond): float
    {
        return (max($fFirst, $fSecond) + 0.05) / (min($fFirst, $fSecond) + 0.05);
    }

    private static function mix(string $sColor, string $sTarget, int $iPercent): string
    {
        $sHex = '#';
        foreach ([1, 3, 5] as $iOffset) {
            $iChannel = hexdec(substr($sColor, $iOffset, 2));
            $iTarget = hexdec(substr($sTarget, $iOffset, 2));
            $sHex .= sprintf('%02x', round($iChannel + ($iTarget - $iChannel) * $iPercent / 100));
        }

        return $sHex;
    }
}
