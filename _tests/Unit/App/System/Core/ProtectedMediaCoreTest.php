<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core;

use PH7\ProtectedMediaCore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProtectedMediaCoreTest extends TestCase
{
    #[DataProvider('pictureSourceFilenameProvider')]
    public function testPictureVariantsMapBackToTheirStoredSource(
        string $sFilename,
        string|false $sExpectedSource
    ): void {
        self::assertSame($sExpectedSource, ProtectedMediaCore::getPictureSourceFileName($sFilename));
    }

    public static function pictureSourceFilenameProvider(): array
    {
        return [
            'original picture' => ['image-original.jpg', 'image-original.jpg'],
            'resized picture' => ['image-600.png', 'image-original.png'],
            'unlisted size' => ['image-700.jpg', false],
            'traversal input' => ['../image-600.jpg', false],
            'unsupported extension' => ['image-600.svg', false]
        ];
    }

    public function testVideoPostersAndStreamsShareTheStoredVideoName(): void
    {
        foreach (['.jpg', '-1.jpg', '-2.jpg', '-3.jpg', '-4.jpg', '.mp4', '.webm'] as $sVariant) {
            self::assertSame('clip', ProtectedMediaCore::getVideoSourceFileName('clip' . $sVariant));
        }
    }

    public function testUnsafeMediaFilenameCannotResolveToAFile(): void
    {
        self::assertFalse(ProtectedMediaCore::getFilePath('picture', 'member', 1, '../secret.jpg'));
    }
}
