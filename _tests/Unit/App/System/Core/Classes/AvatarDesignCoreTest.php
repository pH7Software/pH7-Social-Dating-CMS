<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / App / System / Core / Classes
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Classes;

require_once PH7_PATH_SYS . 'core/classes/design/AvatarDesignCore.php';

use DOMDocument;
use DOMXPath;
use PH7\AvatarDesignCore;
use PH7\Framework\Str\Str;
use PH7\UserCore;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class AvatarDesignCoreTest extends TestCase
{
    public function testMissingPictureUsesTheMemberInitialAndKeepsTheProfileLink(): void
    {
        $oMarkup = $this->avatarMarkup('/icon/female_no_picture-64.svg', ' Élodie "E"');
        self::assertSame('É', $oMarkup->evaluate('string(//a/@data-initial)'));
        self::assertSame('Robin', $oMarkup->evaluate('string(//a/@aria-label)'));
        self::assertSame('/signup/?u=robin&ref=home', $oMarkup->evaluate('string(//a/@href)'));
        self::assertSame(' Élodie "E"', $oMarkup->evaluate('string(//a/@title)'));
        self::assertSame(0, $oMarkup->query('//a[@aria-hidden="true"]')->length);
    }

    public function testEmptyFirstNameFallsBackToUsername(): void
    {
        $oMarkup = $this->avatarMarkup('/icon/male_no_picture-64.svg', '   ');
        self::assertSame('r', $oMarkup->evaluate('string(//a/@data-initial)'));
    }

    public function testMissingPictureKeepsTheWholeFirstGrapheme(): void
    {
        foreach (["E\u{0301}" => 'lodie', '👩🏽‍💻' => ' Lee'] as $sInitial => $sRest) {
            $oMarkup = $this->avatarMarkup('/icon/visitor_no_picture-64.svg', $sInitial . $sRest);
            self::assertSame($sInitial, $oMarkup->evaluate('string(//a/@data-initial)'));
        }
    }

    public function testPhotosAndPendingReviewKeepTheirImages(): void
    {
        foreach (['/user/avatar/img/robin/portrait-64.jpg', '/icon/pending-64.svg'] as $sUrl) {
            $oMarkup = $this->avatarMarkup($sUrl, 'Robin');
            self::assertSame(0, $oMarkup->query('//a[@data-initial]')->length);
            self::assertSame($sUrl, $oMarkup->evaluate('string(//a/img/@src)'));
        }
    }

    private function avatarMarkup(string $sUrl, string $sFirstName): DOMXPath
    {
        if (!defined('PH7_ADMIN_USERNAME')) {
            define('PH7_ADMIN_USERNAME', 'admin');
        }
        if (!defined('PH7_GHOST_USERNAME')) {
            define('PH7_GHOST_USERNAME', 'ghost');
        }

        $oUser = $this->createStub(UserCore::class);
        $oUser->method('getProfileSignupLink')->willReturn('/signup/?u=robin&ref=home');
        $oAvatar = $this->getMockBuilder(AvatarDesignCore::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUserAvatar'])
            ->getMock();
        $oAvatar->expects(self::once())->method('getUserAvatar')
            ->with('robin', 'female', 64, false)
            ->willReturn($sUrl);
        (new ReflectionProperty(AvatarDesignCore::class, 'oUser'))->setValue($oAvatar, $oUser);
        (new ReflectionProperty(AvatarDesignCore::class, 'oStr'))->setValue($oAvatar, new Str());

        ob_start();
        try {
            $oAvatar->get('robin', $sFirstName, 'female', 64);
            $sHtml = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $oDocument = new DOMDocument();
        $oDocument->loadHTML('<meta charset="utf-8">' . $sHtml);
        return new DOMXPath($oDocument);
    }
}
