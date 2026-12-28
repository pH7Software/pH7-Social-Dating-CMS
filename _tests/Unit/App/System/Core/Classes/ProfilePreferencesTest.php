<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Classes;

use PH7\GenderTypeUserCore;
use PHPUnit\Framework\TestCase;

final class ProfilePreferencesTest extends TestCase
{
    public function testPreferencesOnlyIncludeSupportedChoicesInTheirOriginalOrder(): void
    {
        self::assertSame('male,female,couple', GenderTypeUserCore::filterMatchSex('male,female,couple'));
        self::assertSame('female,male', GenderTypeUserCore::filterMatchSex('female,other,male,female'));
        self::assertSame('', GenderTypeUserCore::filterMatchSex(''));
        self::assertSame('', GenderTypeUserCore::filterMatchSex('unknown'));
    }

    public function testBrowseLinkIncludesOnlySelectedGenders(): void
    {
        self::assertSame('&amp;sex[]=male&amp;sex[]=female', GenderTypeUserCore::getMatchSearch('male,female'));
        self::assertSame('', GenderTypeUserCore::getMatchSearch(''));
    }
}
