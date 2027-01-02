<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2027, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

final class MediaSearchCoreModel
{
    public const PICTURE = 'picture';
    public const VIDEO = 'video';
    public const APPROVED_STATUS = '1';

    /**
     * @param int|string $mLooking
     * @param bool       $bCount
     * @param string     $sOrderBy
     * @param int        $iSort
     * @param int|null   $iOffset
     * @param int|null   $iLimit
     * @param string     $sApproved
     */
    public static function search(
        string $sMediaType,
        $mLooking,
        $bCount,
        $sOrderBy,
        $iSort,
        $iOffset,
        $iLimit,
        $sApproved,
        int $iViewerId,
        bool $bCanBypassProfilePrivacy
    ): int|array {
        $bCount = (bool)$bCount;
        $iOffset = (int)$iOffset;
        $iLimit = (int)$iLimit;
        $sLooking = trim($mLooking);
        $bSearchById = ctype_digit($sLooking);
        $aMedia = self::getMediaConfiguration($sMediaType);

        $rStmt = Db::getInstance()->prepare(
            self::buildSearchQuery($aMedia, $bCount, $bSearchById, $sOrderBy, $iSort, $bCanBypassProfilePrivacy)
        );
        self::bindSearchParameters(
            $rStmt,
            $sLooking,
            $bSearchById,
            $sApproved,
            $iViewerId,
            $bCanBypassProfilePrivacy
        );

        if (!$bCount) {
            $rStmt->bindValue(':offset', $iOffset, \PDO::PARAM_INT);
            $rStmt->bindValue(':limit', $iLimit, \PDO::PARAM_INT);
        }

        $rStmt->execute();
        $mResults = self::fetchSearchResults($rStmt, $bCount);
        Db::free($rStmt);

        return $mResults;
    }

    /**
     * @return array{mediaTable: string, albumTable: string, alias: string, idColumn: string}
     */
    private static function getMediaConfiguration(string $sMediaType): array
    {
        return match ($sMediaType) {
            self::PICTURE => [
                'mediaTable' => DbTableName::PICTURE,
                'albumTable' => DbTableName::ALBUM_PICTURE,
                'alias' => 'p',
                'idColumn' => 'pictureId',
            ],
            self::VIDEO => [
                'mediaTable' => DbTableName::VIDEO,
                'albumTable' => DbTableName::ALBUM_VIDEO,
                'alias' => 'v',
                'idColumn' => 'videoId',
            ],
            default => throw new \InvalidArgumentException('Unsupported media type for search.'),
        };
    }

    /**
     * @param array{mediaTable: string, albumTable: string, alias: string, idColumn: string} $aMedia
     */
    private static function buildSearchQuery(
        array $aMedia,
        bool $bCount,
        bool $bSearchById,
        $sOrderBy,
        $iSort,
        bool $bCanBypassProfilePrivacy
    ): string {
        $sAlias = $aMedia['alias'];
        $sLimit = $bCount ? '' : 'LIMIT :offset, :limit';

        return 'SELECT ' . self::buildSelectClause($aMedia, $bCount) . ' FROM' .
            Db::prefix($aMedia['mediaTable']) . 'AS ' . $sAlias . ' INNER JOIN' .
            Db::prefix($aMedia['albumTable']) . 'AS a ON ' . $sAlias . '.albumId = a.albumId AND ' .
            $sAlias . '.profileId = a.profileId INNER JOIN' . Db::prefix(DbTableName::MEMBER) .
            'AS m ON ' . $sAlias . '.profileId = m.profileId INNER JOIN' .
            Db::prefix(DbTableName::MEMBER_PRIVACY) . 'AS mp ON ' . $sAlias . '.profileId = mp.profileId WHERE ' .
            self::buildSearchCondition($aMedia, $bSearchById) .
            ' AND ' . $sAlias . '.approved = :approved AND a.approved = :albumApproved' .
            ' AND mp.searchProfile = :searchProfile' .
            self::buildPrivacyCondition($sAlias, $bCanBypassProfilePrivacy) .
            SearchCoreModel::order($sOrderBy, $iSort, $sAlias) . $sLimit;
    }

    /**
     * @param array{mediaTable: string, albumTable: string, alias: string, idColumn: string} $aMedia
     */
    private static function buildSelectClause(array $aMedia, bool $bCount): string
    {
        $sAlias = $aMedia['alias'];

        return $bCount
            ? 'COUNT(' . $sAlias . '.' . $aMedia['idColumn'] . ')'
            : $sAlias . '.*, a.name, m.username, m.firstName, m.sex';
    }

    /**
     * @param array{mediaTable: string, albumTable: string, alias: string, idColumn: string} $aMedia
     */
    private static function buildSearchCondition(array $aMedia, bool $bSearchById): string
    {
        $sAlias = $aMedia['alias'];

        return $bSearchById
            ? $sAlias . '.' . $aMedia['idColumn'] . ' = :looking'
            : '(' . $sAlias . '.title LIKE :looking OR ' . $sAlias . '.description LIKE :looking)';
    }

    private static function buildPrivacyCondition(string $sMediaAlias, bool $bCanBypassProfilePrivacy): string
    {
        return $bCanBypassProfilePrivacy
            ? ''
            : ' AND (mp.privacyProfile = :privacyAll OR (:viewerId > 0 AND mp.privacyProfile = :privacyMembers) OR (' .
                $sMediaAlias . '.profileId = :ownerViewerId AND mp.privacyProfile = :privacyOnlyMe))';
    }

    private static function bindSearchParameters(
        \PDOStatement $rStmt,
        string $sLooking,
        bool $bSearchById,
        string $sApproved,
        int $iViewerId,
        bool $bCanBypassProfilePrivacy
    ): void {
        $rStmt->bindValue(':looking', $bSearchById ? (int)$sLooking : '%' . $sLooking . '%', $bSearchById ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);
        $rStmt->bindValue(':albumApproved', self::APPROVED_STATUS, \PDO::PARAM_STR);
        $rStmt->bindValue(':searchProfile', PrivacyCore::YES, \PDO::PARAM_STR);

        if ($bCanBypassProfilePrivacy) {
            return;
        }

        $rStmt->bindValue(':privacyAll', PrivacyCore::ALL, \PDO::PARAM_STR);
        $rStmt->bindValue(':privacyMembers', PrivacyCore::ONLY_USERS, \PDO::PARAM_STR);
        $rStmt->bindValue(':privacyOnlyMe', PrivacyCore::ONLY_ME, \PDO::PARAM_STR);
        $rStmt->bindValue(':viewerId', $iViewerId, \PDO::PARAM_INT);
        $rStmt->bindValue(':ownerViewerId', $iViewerId, \PDO::PARAM_INT);
    }

    private static function fetchSearchResults(\PDOStatement $rStmt, bool $bCount): int|array
    {
        return $bCount ? (int)$rStmt->fetchColumn() : $rStmt->fetchAll(\PDO::FETCH_OBJ);
    }
}
