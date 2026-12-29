<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

/** Calendar periods share the local clock used to write joinDate and lastActivity. */
final class SiteStatisticsModel
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    /** @var array<string,string> */
    private readonly array $aStarts;
    private readonly string $sNow;

    private readonly \DateTimeImmutable $oToday;

    public function __construct(\DateTimeImmutable $oNow)
    {
        $this->sNow = $oNow->format(self::DATE_FORMAT);
        // Keep the site date but do calendar arithmetic without DST. A skipped local hour
        // can otherwise roll a previous day into the next one and count today twice.
        $this->oToday = new \DateTimeImmutable($oNow->format('Y-m-d'), new \DateTimeZone('UTC'));
        $this->aStarts = [
            'today' => $oNow->format('Y-m-d 00:00:00'),
            'week' => $this->oToday->modify('monday this week')->format('Y-m-d 00:00:00'),
            'month' => $oNow->format('Y-m-01 00:00:00'),
            'year' => $oNow->format('Y-01-01 00:00:00'),
        ];
    }

    /** @return array<string,array<string,array<string,int>>> */
    public function accounts(): array
    {
        $aGroups = [
            DbTableName::MEMBER => GenderTypeUserCore::GENDERS,
            DbTableName::AFFILIATE => [GenderTypeUserCore::MALE, GenderTypeUserCore::FEMALE],
            DbTableName::ADMIN => [GenderTypeUserCore::MALE, GenderTypeUserCore::FEMALE],
        ];
        $aReport = [];
        foreach ($aGroups as $sTable => $aGenders) {
            $aRows = $this->counts($sTable, ['joined' => 'joinDate', 'active' => 'lastActivity'], true);
            $aMissing = array_fill_keys($aGenders, 0);
            foreach ($aRows as $aRow) {
                if (isset($aMissing[$aRow['sex']])) {
                    $aMissing[$aRow['sex']] = (int)$aRow['undated'];
                }
            }
            $aReport['undated'][$sTable] = ['all' => array_sum(array_column($aRows, 'undated'))] + $aMissing;

            foreach (['joined', 'active'] as $sMetric) {
                $aTotals = array_fill_keys([...array_keys($this->aStarts), 'all'], 0);
                $aValues = array_fill_keys($aGenders, $aTotals);
                foreach ($aRows as $aRow) {
                    foreach ($aTotals as $sPeriod => $iCount) {
                        $iValue = (int)$aRow[$sMetric . '_' . $sPeriod];
                        $aTotals[$sPeriod] += $iValue;
                        if (isset($aValues[$aRow['sex']])) {
                            $aValues[$aRow['sex']][$sPeriod] = $iValue;
                        }
                    }
                }
                $aReport[$sMetric][$sTable] = ['all' => $aTotals] + $aValues;
            }
        }

        return $aReport;
    }

    /** @return array<string,array<string,int>> */
    public function content(): array
    {
        $aData = [];
        foreach ([
            DbTableName::BLOG, DbTableName::NOTE, DbTableName::MESSAGE, DbTableName::COMMENT_PROFILE,
            DbTableName::COMMENT_PICTURE, DbTableName::COMMENT_VIDEO, DbTableName::COMMENT_BLOG, DbTableName::COMMENT_NOTE
        ] as $sTable) {
            $sDate = $sTable === DbTableName::MESSAGE ? 'sendDate' : 'createdDate';
            $aRow = $this->counts($sTable, ['items' => $sDate], false)[0];
            foreach ([...array_keys($this->aStarts), 'all'] as $sPeriod) {
                $aData[$sTable][$sPeriod] = (int)$aRow['items_' . $sPeriod];
            }
        }

        return $aData;
    }

    /**
     * Keep today in the live chart, but compare only complete days in site time.
     *
     * Pending counts reflect current account status. The activation date is unknown.
     *
     * @return array{days: array<string,array<string,int>>, weeks: list<array<string,int|string>>, pending: array<string,int>, previous_pending: array<string,int>, previous_week_active: int}
     */
    public function registrationReport(): array
    {
        $aHistory = $this->registrationHistory();
        $aDays = $aHistory['days'];
        $aWeeks = [];
        $aCompleteDays = array_slice($aDays, 0, -1, true);
        foreach (array_chunk($aCompleteDays, 7, true) as $aWeek) {
            $aTotals = ['start' => array_key_first($aWeek), 'end' => array_key_last($aWeek)];
            foreach (['all', ...GenderTypeUserCore::GENDERS] as $sGroup) {
                $aTotals[$sGroup] = array_sum(array_column($aWeek, $sGroup));
            }
            $aWeeks[] = $aTotals;
        }

        $aHistory['days'] = array_slice($aDays, -7, null, true);
        $aHistory['weeks'] = array_reverse($aWeeks);

        return $aHistory;
    }

    /**
     * Count each earlier signup once. A later message from the same person can be on a different subject.
     *
     * @return array{sent: int, answered: int}
     */
    public function firstWeekMessages(): array
    {
        $sMessages = Db::prefix(DbTableName::MESSAGE);
        $sMembers = Db::prefix(DbTableName::MEMBER);
        $oQuery = Db::getInstance()->prepare(
            "SELECT COUNT(DISTINCT sent.sender) AS writers,
                    COUNT(DISTINCT CASE WHEN EXISTS (
                        SELECT 1 FROM{$sMessages}AS received
                        WHERE received.recipient = sent.sender AND received.sender = sent.recipient
                            AND received.sendDate > sent.sendDate AND received.sendDate < ADDDATE(m.joinDate, 7)
                            AND received.toDelete = ''
                    ) THEN sent.sender END) AS answered
             FROM{$sMembers}AS m
             JOIN{$sMessages}AS sent ON sent.sender = m.profileId
             WHERE m.joinDate >= ? AND m.joinDate < ? AND m.username <> ?
                AND sent.recipient > ? AND sent.recipient <> sent.sender AND sent.toDelete = ''
                AND sent.sendDate >= m.joinDate AND sent.sendDate < ADDDATE(m.joinDate, 7)"
        );
        $oQuery->execute([
            $this->oToday->modify('-14 days')->format('Y-m-d'),
            $this->oToday->modify('-7 days')->format('Y-m-d'),
            PH7_GHOST_USERNAME,
            PH7_GHOST_ID
        ]);
        $aCounts = $oQuery->fetch(\PDO::FETCH_ASSOC);
        Db::free($oQuery);

        return ['sent' => (int)$aCounts['writers'], 'answered' => (int)$aCounts['answered']];
    }

    /** @return array{days: array<string,array<string,int>>, pending: array<string,int>, previous_pending: array<string,int>, previous_week_active: int} */
    private function registrationHistory(): array
    {
        $aDays = [];
        for ($iDays = 14; $iDays >= 0; --$iDays) {
            $sDate = $this->oToday->modify("-$iDays days")->format('Y-m-d');
            $aDays[$sDate] = array_fill_keys(['all', ...GenderTypeUserCore::GENDERS], 0);
        }

        $aSteps = [
            RegistrationCore::EMAIL_ACTIVATION => 'email',
            RegistrationCore::MANUAL_ACTIVATION => 'manual',
            RegistrationCore::SMS_ACTIVATION => 'sms'
        ];
        $aPending = array_fill_keys($aSteps, 0);
        $aPreviousPending = $aPending;
        // Both signup weeks use current status. Skip today, which is still in progress.
        $sToday = array_key_last($aDays);
        $aLatestWeek = array_slice($aDays, -8, 7, true);
        $sActivityStart = array_key_first($aLatestWeek);

        // Include today because a newer lastActivity overwrites evidence from the last complete week.
        $iPreviousWeekActive = 0;
        $oQuery = Db::getInstance()->prepare(
            'SELECT DATE(joinDate) AS joined, sex, active, ban, COUNT(*) AS registrations,
                    COUNT(CASE WHEN lastActivity BETWEEN ? AND ? THEN 1 END) AS recent
             FROM' . Db::prefix(DbTableName::MEMBER) .
            'WHERE joinDate BETWEEN ? AND ? AND username <> ? GROUP BY DATE(joinDate), sex, active, ban'
        );
        $oQuery->execute([
            $sActivityStart . ' 00:00:00', $this->sNow,
            array_key_first($aDays) . ' 00:00:00', $this->sNow, PH7_GHOST_USERNAME
        ]);
        while ($aRow = $oQuery->fetch(\PDO::FETCH_ASSOC)) {
            $sDate = $aRow['joined'];
            $iCount = (int)$aRow['registrations'];
            $aDays[$sDate]['all'] += $iCount;
            if (isset(GenderTypeUserCore::GENDERS[$aRow['sex']])) {
                $aDays[$sDate][$aRow['sex']] += $iCount;
            }

            if ($sDate < $sActivityStart) {
                $iPreviousWeekActive += (int)$aRow['recent'];
            }

            $sStep = $aSteps[$aRow['active']] ?? null;
            if ($sStep === null || (int)$aRow['ban'] !== 0 || $sDate === $sToday) {
                continue;
            }
            if (isset($aLatestWeek[$sDate])) {
                $aPending[$sStep] += $iCount;
            } else {
                $aPreviousPending[$sStep] += $iCount;
            }
        }

        return [
            'days' => $aDays,
            'pending' => $aPending,
            'previous_pending' => $aPreviousPending,
            'previous_week_active' => $iPreviousWeekActive
        ];
    }

    /**
     * One pass per table. Identifiers come only from the fixed mappings above.
     * Imported rows without dates count towards inventory, never towards activity or a calendar period.
     *
     * @param array<string,string> $aColumns
     *
     * @return list<array<string,mixed>>
     */
    private function counts(string $sTable, array $aColumns, bool $bAccounts): array
    {
        $aSelect = [];
        if ($bAccounts) {
            $aSelect[] = 'sex';
            // Old MySQL imports can have a zero date instead of NULL.
            $aSelect[] = "COUNT(CASE WHEN joinDate IS NULL OR joinDate < '1000-01-01' THEN 1 END) AS undated";
        }
        $aParams = [];
        foreach ($aColumns as $sKey => $sDate) {
            foreach ($this->aStarts as $sPeriod => $sStart) {
                $aSelect[] = "COUNT(CASE WHEN $sDate BETWEEN ? AND ? THEN 1 END) AS {$sKey}_$sPeriod";
                $aParams[] = $sStart;
                $aParams[] = $this->sNow;
            }
            $sUnknown = $sKey === 'active' ? '' : " OR $sDate IS NULL";
            $aSelect[] = "COUNT(CASE WHEN $sDate <= ?$sUnknown THEN 1 END) AS {$sKey}_all";
            $aParams[] = $this->sNow;
        }

        $sSql = 'SELECT ' . implode(', ', $aSelect) . ' FROM' . Db::prefix($sTable);
        if ($bAccounts) {
            // Only the members table has a placeholder for deleted profiles.
            if ($sTable === DbTableName::MEMBER) {
                $sSql .= 'WHERE username <> ? ';
                $aParams[] = PH7_GHOST_USERNAME;
            }
            $sSql .= 'GROUP BY sex';
        } elseif ($sTable === DbTableName::NOTE) {
            $sSql .= 'WHERE approved = 1';
        }
        $oQuery = Db::getInstance()->prepare($sSql);
        $oQuery->execute($aParams);

        return $oQuery->fetchAll(\PDO::FETCH_ASSOC);
    }
}
