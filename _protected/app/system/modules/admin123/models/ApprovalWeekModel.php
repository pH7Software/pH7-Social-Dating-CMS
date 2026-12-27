<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

/** Members still waiting for manual approval in a dashboard signup week. */
final readonly class ApprovalWeekModel
{
    private const FILTER = 'WHERE m.active = :manual AND m.ban = 0 AND m.username <> :ghost
                            AND m.joinDate >= :start AND m.joinDate < :until';

    private function __construct(private \DateTimeImmutable $oStart)
    {
    }

    public static function fromStart(string $sStart): ?self
    {
        // The report supplies local calendar labels. Add days without applying a second timezone shift.
        $oStart = \DateTimeImmutable::createFromFormat('!Y-m-d', $sStart, new \DateTimeZone('UTC'));
        if (!$oStart || $oStart->format('Y-m-d') !== $sStart) {
            return null;
        }

        return new self($oStart);
    }

    public function start(): string
    {
        return $this->oStart->format('Y-m-d');
    }

    public function end(): string
    {
        return $this->oStart->modify('+6 days')->format('Y-m-d');
    }

    public function total(): int
    {
        $oQuery = Db::getInstance()->prepare(
            'SELECT COUNT(*) FROM' . Db::prefix(DbTableName::MEMBER) . 'AS m ' . self::FILTER
        );
        $oQuery->execute($this->parameters());

        return (int)$oQuery->fetchColumn();
    }

    /** @return list<\stdClass> */
    public function members(int $iOffset, int $iLimit): array
    {
        $oQuery = Db::getInstance()->prepare(
            'SELECT m.*, g.name AS membershipName FROM' . Db::prefix(DbTableName::MEMBER) .
            'AS m LEFT JOIN' . Db::prefix(DbTableName::MEMBERSHIP) . 'AS g ON m.groupId = g.groupId ' .
            self::FILTER . ' ORDER BY m.joinDate, m.profileId LIMIT :limit OFFSET :offset'
        );
        foreach ($this->parameters() as $sName => $mValue) {
            $oQuery->bindValue(':' . $sName, $mValue);
        }
        $oQuery->bindValue(':limit', $iLimit, \PDO::PARAM_INT);
        $oQuery->bindValue(':offset', $iOffset, \PDO::PARAM_INT);
        $oQuery->execute();

        return $oQuery->fetchAll(\PDO::FETCH_OBJ);
    }

    /** @return array{manual: int, ghost: string, start: string, until: string} */
    private function parameters(): array
    {
        return [
            'manual' => RegistrationCore::MANUAL_ACTIVATION,
            'ghost' => PH7_GHOST_USERNAME,
            'start' => $this->start() . ' 00:00:00',
            'until' => $this->oStart->modify('+7 days')->format('Y-m-d 00:00:00')
        ];
    }
}
