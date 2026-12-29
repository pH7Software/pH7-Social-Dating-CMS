<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Models;

use PH7\Framework\Cache\Cache;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\PictureCoreModel;
use PH7\UserCoreModel;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MemberPrivacyTest extends TestCase
{
    private string $sCacheDir;
    private \PDO $oDatabase;

    protected function setUp(): void
    {
        $this->sCacheDir = sys_get_temp_dir() . '/ph7-preferences-' . bin2hex(random_bytes(8)) . DIRECTORY_SEPARATOR;
        mkdir($this->sCacheDir, 0700);
        $this->oDatabase = PHP_VERSION_ID >= 80400 ? new \Pdo\Sqlite('sqlite::memory:') : new \PDO('sqlite::memory:');
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');

    }

    protected function tearDown(): void
    {
        if (!is_dir($this->sCacheDir)) {
            return;
        }

        $oIterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sCacheDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($oIterator as $oPath) {
            $oPath->isDir() ? rmdir($oPath->getPathname()) : unlink($oPath->getPathname());
        }

        rmdir($this->sCacheDir);
    }

    public function testEachMemberCanOptOutOfOneChannelWithoutChangingAnother(): void
    {
        $this->oDatabase->exec(
            'CREATE TABLE ph7_members_notifications (profileId INTEGER PRIMARY KEY, newMsg INTEGER, friendRequest INTEGER, enableNewsletters INTEGER)'
        );
        $this->oDatabase->exec('INSERT INTO ph7_members_notifications VALUES (1, 1, 0, 0), (2, 0, 1, 1)');
        $oMembers = new class ($this->sCacheDir) extends UserCoreModel {
            public function __construct(string $sDirectory)
            {
                $this->orm = \PH7\Framework\Mvc\Model\Engine\Record::getInstance();
                $this->cache = (new Cache)->enabled(true)->setCacheDir($sDirectory);
            }
        };

        self::assertTrue($oMembers->isNotification(1, 'newMsg'));
        self::assertFalse($oMembers->isNotification(1, 'friendRequest'));
        self::assertFalse($oMembers->isNotification(1, 'enableNewsletters'));
        self::assertTrue($oMembers->isNotification(2, 'friendRequest'));
        self::assertFalse($oMembers->isNotification(2, 'newMsg'));

        $oMembers->setNotification('newMsg', '0', 1);
        self::assertFalse($oMembers->isNotification(1, 'newMsg'));
        $oMembers->setNotification('newMsg', '1', 1);
        self::assertTrue($oMembers->isNotification(1, 'newMsg'));
        self::assertFalse($oMembers->isNotification(2, 'newMsg'));
        self::assertFalse($oMembers->isNotification(3, 'newMsg'));
    }

    public function testPhotoSelectionRequiresAMatchingOwnerAndAlbum(): void
    {
        $this->oDatabase->exec('CREATE TABLE ph7_pictures (pictureId INTEGER PRIMARY KEY, albumId INTEGER, profileId INTEGER, file TEXT)');
        $this->oDatabase->exec("INSERT INTO ph7_pictures VALUES (8, 5, 2, 'sunset.jpg')");
        $oPhotos = new PictureCoreModel();

        self::assertSame('sunset.jpg', $oPhotos->getOwnedPhotoFile(8, 5, 2));
        self::assertFalse($oPhotos->getOwnedPhotoFile(8, 5, 1));
        self::assertFalse($oPhotos->getOwnedPhotoFile(8, 6, 2));
        $this->oDatabase->exec('DELETE FROM ph7_pictures WHERE pictureId = 8');
        self::assertFalse($oPhotos->getOwnedPhotoFile(8, 5, 2));
    }
}
