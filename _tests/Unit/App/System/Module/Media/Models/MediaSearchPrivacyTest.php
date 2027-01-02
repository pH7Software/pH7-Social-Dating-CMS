<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Media\Models;

require_once PH7_PATH_SYS_MOD . 'picture/models/PictureModel.php';
require_once PH7_PATH_SYS_MOD . 'video/models/VideoModel.php';

use PH7\DbTableName;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\PictureModel;
use PH7\PrivacyCore;
use PH7\VideoModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MediaSearchPrivacyTest extends TestCase
{
    private \PDO $oDatabase;

    protected function setUp(): void
    {
        $this->oDatabase = PHP_VERSION_ID >= 80400 ? new \Pdo\Sqlite('sqlite::memory:') : new \PDO('sqlite::memory:');
        $this->oDatabase->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'qa_');

        $this->createTables();
        $this->insertFixtures();
    }

    #[DataProvider('mediaModelCases')]
    public function testSearchAndCountRespectAlbumAndProfileVisibility(
        string $sModelClass,
        string $sMediaTable,
        string $sMediaId
    ): void {
        $oModel = (new \ReflectionClass($sModelClass))->newInstanceWithoutConstructor();

        foreach ([
            'guest' => [0, false, [1]],
            'other member' => [7, false, [1, 2]],
            'profile owner' => [3, false, [1, 2, 3]],
            'administrator' => [0, true, [1, 2, 3]],
        ] as $sContext => [$iViewerId, $bIsAdmin, $aExpectedIds]) {
            $iCount = $oModel->search('needle', true, 'title', 1, null, null, '1', $iViewerId, $bIsAdmin);
            $aResults = $oModel->search('needle', false, 'title', 1, 0, 100, '1', $iViewerId, $bIsAdmin);
            $aActualIds = array_map(static fn ($oMedia): int => (int)$oMedia->{$sMediaId}, $aResults);
            sort($aActualIds);

            self::assertSame($aExpectedIds, $aActualIds, "$sContext results in $sMediaTable");
            self::assertSame(count($aExpectedIds), $iCount, "$sContext count in $sMediaTable");
        }
    }

    public static function mediaModelCases(): array
    {
        return [
            'pictures' => [PictureModel::class, DbTableName::PICTURE, 'pictureId'],
            'videos' => [VideoModel::class, DbTableName::VIDEO, 'videoId'],
        ];
    }

    private function createTables(): void
    {
        foreach ([DbTableName::PICTURE, DbTableName::VIDEO] as $sTable) {
            $this->oDatabase->exec("CREATE TABLE qa_$sTable (pictureId INTEGER, videoId INTEGER, profileId INTEGER, albumId INTEGER, title TEXT, description TEXT, approved TEXT, createdDate TEXT)");
        }
        foreach ([DbTableName::ALBUM_PICTURE, DbTableName::ALBUM_VIDEO] as $sTable) {
            $this->oDatabase->exec("CREATE TABLE qa_$sTable (albumId INTEGER, profileId INTEGER, name TEXT, approved TEXT)");
        }
        $this->oDatabase->exec('CREATE TABLE qa_members (profileId INTEGER, username TEXT, firstName TEXT, sex TEXT)');
        $this->oDatabase->exec('CREATE TABLE qa_members_privacy (profileId INTEGER, privacyProfile TEXT, searchProfile TEXT)');
    }

    private function insertFixtures(): void
    {
        $aProfiles = [
            [1, PrivacyCore::ALL, PrivacyCore::YES, '1', '1'],
            [2, PrivacyCore::ONLY_USERS, PrivacyCore::YES, '1', '1'],
            [3, PrivacyCore::ONLY_ME, PrivacyCore::YES, '1', '1'],
            [4, PrivacyCore::ALL, PrivacyCore::NO, '1', '1'],
            [5, PrivacyCore::ALL, PrivacyCore::YES, '0', '1'],
            [6, PrivacyCore::ALL, PrivacyCore::YES, '1', '0'],
        ];
        $oPrivacy = $this->oDatabase->prepare('INSERT INTO qa_members_privacy (profileId, privacyProfile, searchProfile) VALUES (?, ?, ?)');
        $oMember = $this->oDatabase->prepare('INSERT INTO qa_members (profileId, username, firstName, sex) VALUES (?, ?, ?, ?)');
        foreach ($aProfiles as [$iProfileId, $sPrivacy, $sSearchProfile, $sAlbumApproved, $sMediaApproved]) {
            $oPrivacy->execute([$iProfileId, $sPrivacy, $sSearchProfile]);
            $oMember->execute([$iProfileId, "member$iProfileId", "Member $iProfileId", 'female']);
        }

        foreach ([DbTableName::ALBUM_PICTURE, DbTableName::ALBUM_VIDEO] as $sTable) {
            $oAlbum = $this->oDatabase->prepare("INSERT INTO qa_$sTable (albumId, profileId, name, approved) VALUES (?, ?, ?, ?)");
            foreach ($aProfiles as [$iProfileId, , , $sAlbumApproved]) {
                $oAlbum->execute([$iProfileId, $iProfileId, 'Album', $sAlbumApproved]);
            }
        }

        foreach ([DbTableName::PICTURE, DbTableName::VIDEO] as $sTable) {
            $sIdColumn = $sTable === DbTableName::PICTURE ? 'pictureId' : 'videoId';
            $oMedia = $this->oDatabase->prepare("INSERT INTO qa_$sTable ($sIdColumn, profileId, albumId, title, description, approved) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($aProfiles as [$iProfileId, , , , $sMediaApproved]) {
                $oMedia->execute([$iProfileId, $iProfileId, $iProfileId, 'needle', 'description', $sMediaApproved]);
            }
        }
    }
}
