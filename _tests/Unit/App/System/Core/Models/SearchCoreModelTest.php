<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Models;

use PH7\SearchCoreModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchCoreModelTest extends TestCase
{
    #[DataProvider('likeWildcardProvider')]
    public function testLikeWildcardsAreEscapedAsLiteralCharacters(string $sInput, string $sExpected): void
    {
        self::assertSame($sExpected, SearchCoreModel::escapeLikeWildcards($sInput));
    }

    public static function likeWildcardProvider(): array
    {
        return [
            'ordinary text' => ['member', 'member'],
            'percent wildcard' => ['a%b', 'a!%b'],
            'underscore wildcard' => ['a_b', 'a!_b'],
            'escape character' => ['a!b', 'a!!b'],
            'all wildcard characters' => ['a!%_b', 'a!!!%!_b']
        ];
    }
}
