<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Media;

use PH7\Framework\Cache\Cache;
use PH7\PictureModel;
use PH7\VideoModel;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class AlbumCacheTest extends TestCase
{
    public function testAlbumCountsAndListsKeepViewerAndProfileIdsSeparate(): void
    {
        foreach (['Picture', 'Video'] as $sModule) {
            $sDirectory = strtolower($sModule);
            require_once dirname(__DIR__, 6) . "/_protected/app/system/modules/$sDirectory/models/{$sModule}Model.php";

            $aKeys = [];
            $oCache = $this->createMock(Cache::class);
            $oCache->method('start')->willReturnCallback(
                static function (string $sGroup, string $sId) use (&$aKeys, $oCache): Cache {
                    $aKeys[] = $sId;

                    return $oCache;
                }
            );
            $oCache->method('get')->willReturn(1);

            $oClass = new ReflectionClass($sModule === 'Picture' ? PictureModel::class : VideoModel::class);
            $oModel = $oClass->newInstanceWithoutConstructor();
            $oClass->getProperty('cache')->setValue($oModel, $oCache);

            $oModel->totalAlbums(1, 23);
            $oModel->totalAlbums(12, 3);
            $oModel->totalAlbums(null, 123);
            $oModel->album(1, 23, '1', 0, 10, 'createdDate', 4);
            $oModel->album(12, 3, '1', 0, 10, 'createdDate', 4);
            self::assertCount(5, array_unique($aKeys));
        }
    }
}
