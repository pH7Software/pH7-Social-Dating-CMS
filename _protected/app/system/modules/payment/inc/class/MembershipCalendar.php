<?php

/**
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

final class MembershipCalendar
{
    private function __construct()
    {
    }

    public static function expiryDate(?string $sStart, int $iDays): ?\DateTimeImmutable
    {
        if (empty($sStart) || $iDays <= 0) {
            return null;
        }

        return (new \DateTimeImmutable($sStart))->add(new \DateInterval(sprintf('P%dD', $iDays)));
    }

    /**
     * @return array{current: string, proposed: ?string, shorter: bool}|null
     */
    public static function checkoutDates(
        ?\DateTimeImmutable $oExpiry,
        \DateTimeImmutable $oNow,
        int $iDays,
        array $aFormats
    ): ?array {
        if ($oExpiry === null || $oExpiry <= $oNow) {
            return null;
        }

        $oProposed = self::expiryDate($oNow->format(UserCoreModel::DATETIME_FORMAT), $iDays);
        $sDateFormat = $aFormats['textual_date_format'];
        if ($oProposed !== null
            && $oProposed->getTimestamp() !== $oExpiry->getTimestamp()
            && $oProposed->format('Y-m-d') === $oExpiry->format('Y-m-d')
        ) {
            $sDateFormat .= ' ' . $aFormats['time_format'];
        }

        return [
            'current' => $oExpiry->format($sDateFormat),
            'proposed' => $oProposed?->format($sDateFormat),
            'shorter' => $oProposed !== null && $oProposed < $oExpiry
        ];
    }

    public static function expiryEvent(\DateTimeImmutable $oExpiry, \DateTimeImmutable $oNow): ?string
    {
        if ($oExpiry <= $oNow) {
            return null;
        }

        // Calendar files can sync to shared devices. Leave out site and member details.
        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Membership Calendar//Expiry 1.0//EN',
            'BEGIN:VEVENT',
            'UID:' . bin2hex(random_bytes(16)),
            'DTSTAMP:' . gmdate('Ymd\THis\Z', $oNow->getTimestamp()),
            'DTSTART;VALUE=DATE:' . $oExpiry->format('Ymd'),
            'CLASS:PRIVATE',
            'TRANSP:TRANSPARENT',
            self::summary(t('Membership expires')),
            'END:VEVENT',
            'END:VCALENDAR',
            ''
        ]);
    }

    private static function summary(string $sTitle): string
    {
        $sLine = 'SUMMARY:' . strtr($sTitle, [
            '\\' => '\\\\', ',' => '\\,', ';' => '\\;', "\r\n" => '\\n', "\r" => '\\n', "\n" => '\\n'
        ]);

        // RFC 5545 folds at 75 octets, including the continuation space.
        $aLines = [];
        while (strlen($sLine) > 75) {
            $sPart = mb_strcut($sLine, 0, 75, 'UTF-8');
            $aLines[] = $sPart;
            $sLine = ' ' . substr($sLine, strlen($sPart));
        }
        $aLines[] = $sLine;

        return implode("\r\n", $aLines);
    }
}
