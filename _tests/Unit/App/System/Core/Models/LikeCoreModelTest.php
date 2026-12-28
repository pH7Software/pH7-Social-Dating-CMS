<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Models;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\LikeCoreModel;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class LikeCoreModelTest extends TestCase
{
    public function testVoteCountsReflectTheCurrentRowForEachPage(): void
    {
        $oDb = (new ReflectionClass(Db::class))->newInstanceWithoutConstructor();
        $oPdo = new PDO('sqlite::memory:');
        (new ReflectionProperty(Db::class, 'oInstance'))->setValue(null, $oDb);
        (new ReflectionProperty(Db::class, 'oDb'))->setValue(null, $oPdo);
        $oPdo->exec('CREATE TABLE likes (keyId TEXT PRIMARY KEY, votes INTEGER, lastIp TEXT)');
        $sPage = 'https://example.org/photos/?album=summer';
        $oModel = (new ReflectionClass(LikeCoreModel::class))->newInstanceWithoutConstructor();

        self::assertSame([], $oModel->select($sPage));
        $oPdo->prepare('INSERT INTO likes VALUES (?, 1, ?)')->execute([$sPage, '192.0.2.1']);
        self::assertSame(1, $oModel->select($sPage)[0]->votes);
        $oPdo->exec('UPDATE likes SET votes = 2');
        self::assertSame(2, $oModel->select($sPage)[0]->votes);
        self::assertSame([], $oModel->select('https://example.org/photos/'));
    }
}
