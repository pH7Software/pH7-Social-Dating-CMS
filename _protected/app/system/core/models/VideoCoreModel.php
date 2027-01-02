<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Mvc\Model\Engine\Model;

class VideoCoreModel extends Model
{
    public const CACHE_GROUP = 'db/sys/mod/video';
    public const CACHE_TIME = 172800;
    public const CREATED = 'createdDate';
    public const UPDATED = 'updatedDate';

    public function getOwnedVideoFile(int $iVideoId, int $iAlbumId, int $iProfileId): string|false
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT file FROM' . Db::prefix(DbTableName::VIDEO) .
            'WHERE videoId = :videoId AND albumId = :albumId AND profileId = :profileId'
        );
        $rStmt->bindValue(':videoId', $iVideoId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->execute();
        $mFile = $rStmt->fetchColumn();
        Db::free($rStmt);

        return is_string($mFile) && $mFile !== '' ? $mFile : false;
    }

    public function isApprovedMediaAsset(
        int $iProfileId,
        int $iAlbumId,
        string $sFilename,
        string|false $sSourceFilename,
        bool $bIsAdmin
    ): bool {
        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(a.albumId) FROM' . Db::prefix(DbTableName::ALBUM_VIDEO) . 'AS a LEFT JOIN' .
            Db::prefix(DbTableName::VIDEO) . 'AS v ON v.profileId = a.profileId AND v.albumId = a.albumId ' .
            'WHERE a.profileId = :profileId AND a.albumId = :albumId AND ' .
            '(a.approved = :approvedAlbum OR :isAdminAlbum = 1) AND ' .
            '(a.thumb = :filename OR (v.file = :sourceFilename AND (v.approved = :approvedVideo OR :isAdminVideo = 1)))'
        );
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':approvedAlbum', '1', \PDO::PARAM_STR);
        $rStmt->bindValue(':isAdminAlbum', (int)$bIsAdmin, \PDO::PARAM_INT);
        $rStmt->bindValue(':filename', $sFilename, \PDO::PARAM_STR);
        $rStmt->bindValue(':sourceFilename', $sSourceFilename === false ? '' : $sSourceFilename, \PDO::PARAM_STR);
        $rStmt->bindValue(':approvedVideo', '1', \PDO::PARAM_STR);
        $rStmt->bindValue(':isAdminVideo', (int)$bIsAdmin, \PDO::PARAM_INT);
        $rStmt->execute();
        $bIsAuthorized = (int)$rStmt->fetchColumn() > 0;
        Db::free($rStmt);

        return $bIsAuthorized;
    }

    public function isAlbumApproved(int $iProfileId, int $iAlbumId): bool
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(albumId) FROM' . Db::prefix(DbTableName::ALBUM_VIDEO) .
            'WHERE profileId = :profileId AND albumId = :albumId AND approved = :approved'
        );
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':approved', '1', \PDO::PARAM_STR);
        $rStmt->execute();
        $bIsApproved = (int)$rStmt->fetchColumn() > 0;
        Db::free($rStmt);

        return $bIsApproved;
    }

    /**
     * @param int|null $iProfileId
     * @param int|null $iAlbumId
     * @param string   $sApproved  '1' = Approved | '0' = Pending
     * @param int      $iOffset
     * @param int      $iLimit
     * @param string   $sOrder
     *
     * @return array|\stdClass
     */
    public function album($iProfileId, $iAlbumId, $sApproved, $iOffset, $iLimit, $sOrder = self::CREATED, $iViewerId = 0, $bIsAdmin = false)
    {
        $sCacheId = implode('_', [
            'album',
            $iProfileId ?? 'all',
            $iAlbumId ?? 'all',
            $sApproved,
            $iOffset,
            $iLimit,
            $sOrder,
            $iViewerId,
            (int)$bIsAdmin
        ]);
        $this->cache->start(self::CACHE_GROUP, $sCacheId, static::CACHE_TIME);

        if (!$mData = $this->cache->get()) {
            $iOffset = (int)$iOffset;
            $iLimit = (int)$iLimit;

            $bIsProfileId = $iProfileId !== null;
            $bIsAlbumId = $iAlbumId !== null;

            $sSqlProfileId = $bIsProfileId ? ' a.profileId = :profileId AND ' : '';
            $sSqlAlbum = $bIsAlbumId ? ' a.albumId=:albumId AND ' : '';
            $sSqlPrivacy = $bIsAdmin ? '' : ' AND (p.privacyProfile = :privacyAll OR (:viewerId > 0 AND p.privacyProfile = :privacyMembers) OR (a.profileId = :ownerViewerId AND p.privacyProfile = :privacyOnlyMe))';
            $sSqlSearchable = $bIsProfileId ? '' : ' AND p.searchProfile = :searchProfile';
            $sSqlQuery = 'SELECT a.*, m.username, m.firstName, m.sex FROM' . Db::prefix(DbTableName::ALBUM_VIDEO) .
                'AS a INNER JOIN' . Db::prefix(DbTableName::MEMBER) . 'AS m ON a.profileId = m.profileId INNER JOIN' .
                Db::prefix(DbTableName::MEMBER_PRIVACY) . 'AS p ON p.profileId = m.profileId WHERE' .
                $sSqlProfileId . $sSqlAlbum . ' a.approved=:approved' . $sSqlPrivacy . $sSqlSearchable . ' ORDER BY ' .
                $sOrder . ' DESC LIMIT :offset, :limit';

            $rStmt = Db::getInstance()->prepare($sSqlQuery);
            if ($bIsProfileId) {
                $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
            }
            if ($bIsAlbumId) {
                $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
            }
            $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);
            if (!$bIsAdmin) {
                $rStmt->bindValue(':privacyAll', PrivacyCore::ALL, \PDO::PARAM_STR);
                $rStmt->bindValue(':privacyMembers', PrivacyCore::ONLY_USERS, \PDO::PARAM_STR);
                $rStmt->bindValue(':privacyOnlyMe', PrivacyCore::ONLY_ME, \PDO::PARAM_STR);
                $rStmt->bindValue(':viewerId', $iViewerId, \PDO::PARAM_INT);
                $rStmt->bindValue(':ownerViewerId', $iViewerId, \PDO::PARAM_INT);
            }
            if (!$bIsProfileId) {
                $rStmt->bindValue(':searchProfile', PrivacyCore::YES, \PDO::PARAM_STR);
            }

            $rStmt->bindParam(':offset', $iOffset, \PDO::PARAM_INT);
            $rStmt->bindParam(':limit', $iLimit, \PDO::PARAM_INT);

            $rStmt->execute();
            $mData = ($bIsProfileId && $bIsAlbumId) ? $rStmt->fetch(\PDO::FETCH_OBJ) : $rStmt->fetchAll(\PDO::FETCH_OBJ);
            Db::free($rStmt);
            $this->cache->put($mData);
        }

        return $mData;
    }

    /**
     * @param int      $iProfileId
     * @param int      $iAlbumId
     * @param int|null $iVideoId
     *
     * @return bool
     */
    public function deleteVideo($iProfileId, $iAlbumId, $iVideoId = null)
    {
        $bVideoId = $iVideoId !== null;

        $sSqlVideoId = $bVideoId ? ' AND videoId=:videoId ' : '';
        $rStmt = Db::getInstance()->prepare('DELETE FROM' . Db::prefix(DbTableName::VIDEO) . 'WHERE profileId=:profileId AND albumId=:albumId' . $sSqlVideoId);
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        if ($bVideoId) {
            $rStmt->bindValue(':videoId', $iVideoId, \PDO::PARAM_INT);
        }

        return $rStmt->execute();
    }
}
