<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Mvc\Model\Engine\Model;

class PictureCoreModel extends Model
{
    public const CACHE_GROUP = 'db/sys/mod/picture';
    public const CACHE_TIME = 172800;
    public const CREATED = 'createdDate';
    public const UPDATED = 'updatedDate';

    public function getOwnedPhotoFile(int $iPictureId, int $iAlbumId, int $iProfileId): string|false
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT file FROM' . Db::prefix(DbTableName::PICTURE) .
            'WHERE pictureId = :pictureId AND albumId = :albumId AND profileId = :profileId'
        );
        $rStmt->bindValue(':pictureId', $iPictureId, \PDO::PARAM_INT);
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
            'SELECT COUNT(a.albumId) FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) . 'AS a LEFT JOIN' .
            Db::prefix(DbTableName::PICTURE) . 'AS p ON p.profileId = a.profileId AND p.albumId = a.albumId ' .
            'WHERE a.profileId = :profileId AND a.albumId = :albumId AND ' .
            '(a.approved = :approvedAlbum OR :isAdminAlbum = 1) AND ' .
            '(a.thumb = :filename OR (p.file = :sourceFilename AND (p.approved = :approvedPicture OR :isAdminPicture = 1)))'
        );
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':approvedAlbum', '1', \PDO::PARAM_STR);
        $rStmt->bindValue(':isAdminAlbum', (int)$bIsAdmin, \PDO::PARAM_INT);
        $rStmt->bindValue(':filename', $sFilename, \PDO::PARAM_STR);
        $rStmt->bindValue(':sourceFilename', $sSourceFilename === false ? '' : $sSourceFilename, \PDO::PARAM_STR);
        $rStmt->bindValue(':approvedPicture', '1', \PDO::PARAM_STR);
        $rStmt->bindValue(':isAdminPicture', (int)$bIsAdmin, \PDO::PARAM_INT);
        $rStmt->execute();
        $bIsAuthorized = (int)$rStmt->fetchColumn() > 0;
        Db::free($rStmt);

        return $bIsAuthorized;
    }

    public function isAlbumApproved(int $iProfileId, int $iAlbumId): bool
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(albumId) FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) .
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
     * @return \stdClass|array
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
            $sSqlAlbum = $bIsAlbumId ? ' a.albumId = :albumId AND ' : '';
            $sSqlPrivacy = $bIsAdmin ? '' : ' AND (p.privacyProfile = :privacyAll OR (:viewerId > 0 AND p.privacyProfile = :privacyMembers) OR (a.profileId = :ownerViewerId AND p.privacyProfile = :privacyOnlyMe))';
            $sSqlSearchable = $bIsProfileId ? '' : ' AND p.searchProfile = :searchProfile';
            $sSqlQuery = 'SELECT a.*, m.username, m.firstName, m.sex FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) . 'AS a INNER JOIN' .
                Db::prefix(DbTableName::MEMBER) . 'AS m ON a.profileId = m.profileId INNER JOIN' . Db::prefix(DbTableName::MEMBER_PRIVACY) .
                'AS p ON p.profileId = m.profileId WHERE' . $sSqlProfileId . $sSqlAlbum .
                ' a.approved = :approved' . $sSqlPrivacy . $sSqlSearchable . ' ORDER BY ' . $sOrder . ' DESC LIMIT :offset, :limit';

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
     * @param int|null $iPictureId
     *
     * @return bool
     */
    public function deletePhoto($iProfileId, $iAlbumId, $iPictureId = null)
    {
        $bIsPictureId = $iPictureId !== null;

        $sSqlPictureId = $bIsPictureId ? ' AND pictureId = :pictureId ' : '';
        $sSql = 'DELETE FROM' . Db::prefix(DbTableName::PICTURE) . 'WHERE profileId = :profileId AND albumId = :albumId' . $sSqlPictureId;
        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        if ($bIsPictureId) {
            $rStmt->bindValue(':pictureId', $iPictureId, \PDO::PARAM_INT);
        }

        return $rStmt->execute();
    }
}
