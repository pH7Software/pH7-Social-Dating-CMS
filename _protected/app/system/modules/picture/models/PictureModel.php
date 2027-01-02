<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

class PictureModel extends PictureCoreModel
{
    /**
     * @param int    $iProfileId
     * @param string $sTitle
     * @param string $sDescription
     * @param string $sThumb
     * @param string $sCreatedDate
     * @param string $sApproved
     *
     * @return bool
     */
    public function addAlbum($iProfileId, $sTitle, $sDescription, $sThumb, $sCreatedDate, $sApproved = '1')
    {
        $rStmt = Db::getInstance()->prepare('INSERT INTO' . Db::prefix(DbTableName::ALBUM_PICTURE) . '(profileId, name, description, thumb, createdDate, approved)
            VALUES (:profileId, :name, :description, :thumb, :createdDate, :approved)');

        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':name', $sTitle, \PDO::PARAM_STR);
        $rStmt->bindValue(':description', $sDescription, \PDO::PARAM_STR);
        $rStmt->bindValue(':thumb', $sThumb, \PDO::PARAM_STR);
        $rStmt->bindValue(':createdDate', $sCreatedDate, \PDO::PARAM_STR);
        $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);

        return $rStmt->execute();
    }

    /**
     * @param int    $iProfileId
     * @param int    $iAlbumId
     * @param string $sTitle
     * @param string $sDescription
     * @param string $sFile
     * @param string $sCreatedDate
     * @param string $sApproved
     *
     * @return bool
     */
    public function addPhoto($iProfileId, $iAlbumId, $sTitle, $sDescription, $sFile, $sCreatedDate, $sApproved = '1')
    {
        $rStmt = Db::getInstance()->prepare('INSERT INTO' . Db::prefix(DbTableName::PICTURE) . '(profileId, albumId, title, description, file, file_cdn_url, createdDate, approved)
            VALUES (:profileId, :albumId, :title, :description, :file, :file_cdn_url, :createdDate, :approved)');

        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':title', $sTitle, \PDO::PARAM_STR);
        $rStmt->bindValue(':description', $sDescription, \PDO::PARAM_STR);
        $rStmt->bindValue(':file', $sFile, \PDO::PARAM_STR);
        $rStmt->bindValue(':file_cdn_url', '', \PDO::PARAM_STR);
        $rStmt->bindValue(':createdDate', $sCreatedDate, \PDO::PARAM_STR);
        $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);

        return $rStmt->execute();
    }

    /**
     * @param int $iProfileId
     * @param int $iAlbumId
     *
     * @return bool
     */
    public function doesAlbumBelongToProfile($iProfileId, $iAlbumId)
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(albumId) FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) .
            'WHERE profileId = :profileId AND albumId = :albumId'
        );
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->execute();
        $bOwnsAlbum = (bool)$rStmt->fetchColumn();
        Db::free($rStmt);

        return $bOwnsAlbum;
    }

    /**
     * @param int $iProfileId
     * @param int $iAlbumId
     *
     * @return bool
     */
    public function deleteAlbum($iProfileId, $iAlbumId)
    {
        $rStmt = Db::getInstance()->prepare('DELETE FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) . 'WHERE profileId=:profileId AND albumId=:albumId');
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);

        return $rStmt->execute();
    }

    /**
     * @param int $iProfileId
     *
     * @return array
     */
    public function getAlbumsName($iProfileId)
    {
        $this->cache->start(self::CACHE_GROUP, 'albumName' . $iProfileId, static::CACHE_TIME);

        if (!$aData = $this->cache->get()) {
            $rStmt = Db::getInstance()->prepare('SELECT albumId, name FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) . ' WHERE profileId = :profileId');
            $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
            $rStmt->execute();
            $aData = $rStmt->fetchAll(\PDO::FETCH_OBJ);
            Db::free($rStmt);
            $this->cache->put($aData);
        }

        return $aData;
    }

    /**
     * @param int      $iProfileId
     * @param int      $iAlbumId
     * @param int|null $iPictureId '1' = Approved | '0' = Pending
     * @param string   $sApproved
     * @param int      $iOffset
     * @param int      $iLimit
     *
     * @return array|\stdClass
     */
    public function photo($iProfileId, $iAlbumId, $iPictureId, $sApproved, $iOffset, $iLimit)
    {
        $this->cache->start(self::CACHE_GROUP, 'photo' . $iProfileId . $iAlbumId . $iPictureId . $sApproved . $iOffset . $iLimit, static::CACHE_TIME);

        if (!$mData = $this->cache->get()) {
            $iOffset = (int)$iOffset;
            $iLimit = (int)$iLimit;

            $sSqlPictureId = !empty($iPictureId) ? ' p.pictureId=:pictureId AND ' : ' ';
            $rStmt = Db::getInstance()->prepare('SELECT p.*, a.name, m.username, m.firstName, m.sex FROM' . Db::prefix(DbTableName::PICTURE) . 'AS p INNER JOIN' .
                Db::prefix(DbTableName::ALBUM_PICTURE) . 'AS a ON p.albumId = a.albumId INNER JOIN' . Db::prefix(DbTableName::MEMBER) .
                'AS m ON p.profileId = m.profileId WHERE p.profileId=:profileId AND p.albumId=:albumId AND' . $sSqlPictureId . 'p.approved=:approved LIMIT :offset, :limit');

            $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
            $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
            if (!empty($iPictureId)) {
                $rStmt->bindValue(':pictureId', $iPictureId, \PDO::PARAM_INT);
            }
            $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);
            $rStmt->bindParam(':offset', $iOffset, \PDO::PARAM_INT);
            $rStmt->bindParam(':limit', $iLimit, \PDO::PARAM_INT);
            $rStmt->execute();

            $mData = !empty($iPictureId) ? $rStmt->fetch(\PDO::FETCH_OBJ) : $rStmt->fetchAll(\PDO::FETCH_OBJ);
            Db::free($rStmt);
            $this->cache->put($mData);
        }

        return $mData;
    }

    /**
     * @param int|null $iProfileId
     *
     * @return int
     */
    public function totalAlbums($iProfileId = null, $iViewerId = 0, $bIsAdmin = false)
    {
        $this->cache->start(self::CACHE_GROUP, 'totalAlbums' . $iProfileId . $iViewerId . (int)$bIsAdmin, static::CACHE_TIME);

        if (!$iTotalAlbums = $this->cache->get()) {
            $bIsProfileId = $iProfileId !== null;
            $sSqlProfileId = $bIsProfileId ? ' AND a.profileId = :profileId' : '';
            $sSqlPrivacy = $bIsAdmin ? '' : ' AND (p.privacyProfile = :privacyAll OR (:viewerId > 0 AND p.privacyProfile = :privacyMembers) OR (a.profileId = :ownerViewerId AND p.privacyProfile = :privacyOnlyMe))';
            $sSqlSearchable = $bIsProfileId ? '' : ' AND p.searchProfile = :searchProfile';
            $rStmt = Db::getInstance()->prepare(
                'SELECT COUNT(a.albumId) FROM' . Db::prefix(DbTableName::ALBUM_PICTURE) . 'AS a INNER JOIN' .
                Db::prefix(DbTableName::MEMBER_PRIVACY) . 'AS p ON p.profileId = a.profileId WHERE a.approved = :approved' .
                $sSqlProfileId . $sSqlPrivacy . $sSqlSearchable
            );
            if ($iProfileId !== null) {
                $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
            }
            $rStmt->bindValue(':approved', '1', \PDO::PARAM_STR);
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
            $rStmt->execute();
            $iTotalAlbums = (int)$rStmt->fetchColumn();
            Db::free($rStmt);
            $this->cache->put($iTotalAlbums);
        }

        return $iTotalAlbums;
    }

    /**
     * @param int $iProfileId
     *
     * @return int
     */
    public function totalPhotos($iProfileId)
    {
        $this->cache->start(self::CACHE_GROUP, 'totalPhotos' . $iProfileId, static::CACHE_TIME);

        if (!$iTotalPhotos = $this->cache->get()) {
            $rStmt = Db::getInstance()->prepare('SELECT COUNT(pictureId) FROM' . Db::prefix(DbTableName::PICTURE) . 'WHERE profileId = :profileId');
            $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
            $rStmt->execute();
            $iTotalPhotos = (int)$rStmt->fetchColumn();
            Db::free($rStmt);
            $this->cache->put($iTotalPhotos);
        }

        return $iTotalPhotos;
    }

    /**
     * @param int    $iProfileId
     * @param int    $iAlbumId
     * @param string $sTitle
     * @param string $sDescription
     * @param string $sUpdatedDate
     *
     * @return bool
     */
    public function updateAlbum($iProfileId, $iAlbumId, $sTitle, $sDescription, $sUpdatedDate)
    {
        $rStmt = Db::getInstance()->prepare('UPDATE' . Db::prefix(DbTableName::ALBUM_PICTURE) .
            'SET name =:name, description =:description, updatedDate =:updatedDate WHERE profileId=:profileId AND albumId=:albumId');

        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':name', $sTitle, \PDO::PARAM_STR);
        $rStmt->bindValue(':description', $sDescription, \PDO::PARAM_STR);
        $rStmt->bindValue(':updatedDate', $sUpdatedDate, \PDO::PARAM_STR);

        return $rStmt->execute();
    }

    /**
     * @param int    $iProfileId
     * @param int    $iAlbumId
     * @param int    $iPictureId
     * @param string $sTitle
     * @param string $sDescription
     * @param string $sUpdatedDate
     *
     * @return bool
     */
    public function updatePhoto($iProfileId, $iAlbumId, $iPictureId, $sTitle, $sDescription, $sUpdatedDate)
    {
        $rStmt = Db::getInstance()->prepare('UPDATE' . Db::prefix(DbTableName::PICTURE) .
            'SET title =:title, description =:description, updatedDate =:updatedDate WHERE profileId=:profileId AND albumId=:albumId AND pictureId=:pictureId');

        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':albumId', $iAlbumId, \PDO::PARAM_INT);
        $rStmt->bindValue(':pictureId', $iPictureId, \PDO::PARAM_INT);
        $rStmt->bindValue(':title', $sTitle, \PDO::PARAM_STR);
        $rStmt->bindValue(':description', $sDescription, \PDO::PARAM_STR);
        $rStmt->bindValue(':updatedDate', $sUpdatedDate, \PDO::PARAM_STR);

        return $rStmt->execute();
    }

    /**
     * @param int|string $mLooking
     * @param bool       $bCount
     * @param string     $sOrderBy
     * @param int        $iSort
     * @param int        $iOffset
     * @param int        $iLimit
     * @param string     $sApproved
     *
     * @return int|\stdClass
     */
    public function search($mLooking, $bCount, $sOrderBy, $iSort, $iOffset, $iLimit, $sApproved = '1', int $iViewerId = 0, bool $bIsAdmin = false)
    {
        $bCount = (bool)$bCount;
        $iOffset = (int)$iOffset;
        $iLimit = (int)$iLimit;
        $mLooking = trim($mLooking);
        $bDigitSearch = ctype_digit($mLooking);

        $sSqlOrder = SearchCoreModel::order($sOrderBy, $iSort, 'p');

        $sSqlSelect = !$bCount ? 'p.*, a.name, m.username, m.firstName, m.sex' : 'COUNT(p.pictureId)';
        $sSqlLimit = !$bCount ? 'LIMIT :offset, :limit' : '';
        $sSqlLooking = $bDigitSearch ? 'p.pictureId = :looking' : '(p.title LIKE :looking OR p.description LIKE :looking)';
        $sSqlPrivacy = $bIsAdmin ? '' : ' AND (mp.privacyProfile = :privacyAll OR (:viewerId > 0 AND mp.privacyProfile = :privacyMembers) OR (p.profileId = :ownerViewerId AND mp.privacyProfile = :privacyOnlyMe))';

        $rStmt = Db::getInstance()->prepare(
            'SELECT ' . $sSqlSelect . ' FROM' . Db::prefix(DbTableName::PICTURE) . 'AS p INNER JOIN' .
            Db::prefix(DbTableName::ALBUM_PICTURE) . 'AS a ON p.albumId = a.albumId AND p.profileId = a.profileId INNER JOIN' .
            Db::prefix(DbTableName::MEMBER) . 'AS m ON p.profileId = m.profileId INNER JOIN' .
            Db::prefix(DbTableName::MEMBER_PRIVACY) . 'AS mp ON p.profileId = mp.profileId WHERE ' . $sSqlLooking .
            ' AND p.approved = :approved AND a.approved = :albumApproved AND mp.searchProfile = :searchProfile' .
            $sSqlPrivacy . $sSqlOrder . $sSqlLimit
        );

        if ($bDigitSearch) {
            $rStmt->bindValue(':looking', $mLooking, \PDO::PARAM_INT);
        } else {
            $rStmt->bindValue(':looking', '%' . $mLooking . '%', \PDO::PARAM_STR);
        }
        $rStmt->bindValue(':approved', $sApproved, \PDO::PARAM_STR);
        $rStmt->bindValue(':albumApproved', '1', \PDO::PARAM_STR);
        $rStmt->bindValue(':searchProfile', PrivacyCore::YES, \PDO::PARAM_STR);
        if (!$bIsAdmin) {
            $rStmt->bindValue(':privacyAll', PrivacyCore::ALL, \PDO::PARAM_STR);
            $rStmt->bindValue(':privacyMembers', PrivacyCore::ONLY_USERS, \PDO::PARAM_STR);
            $rStmt->bindValue(':privacyOnlyMe', PrivacyCore::ONLY_ME, \PDO::PARAM_STR);
            $rStmt->bindValue(':viewerId', $iViewerId, \PDO::PARAM_INT);
            $rStmt->bindValue(':ownerViewerId', $iViewerId, \PDO::PARAM_INT);
        }

        if (!$bCount) {
            $rStmt->bindParam(':offset', $iOffset, \PDO::PARAM_INT);
            $rStmt->bindParam(':limit', $iLimit, \PDO::PARAM_INT);
        }

        $rStmt->execute();

        if (!$bCount) {
            $mData = $rStmt->fetchAll(\PDO::FETCH_OBJ);
        } else {
            $mData = (int)$rStmt->fetchColumn();
        }

        Db::free($rStmt);

        return $mData;
    }
}
