<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\HotOrNot;

use DOMDocument;
use DOMXPath;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Str\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProfileActionsTest extends TestCase
{
    #[DataProvider('destinations')]
    public function testRightActionMatchesAvailableMessaging(
        bool $is_mail_enabled,
        bool $is_logged,
        string $profile_signup_link,
        string $profile_action_label,
        string $sExpectedUrl
    ): void {
        $data = (object)['username' => 'test-member'];
        $str = new Str();
        $design = $this->createMock(Design::class);
        $design->method('url')->willReturnCallback(
            static function ($sModule, $sController, $sAction, $sUsername = null): void {
                echo '/' . implode('/', array_filter([$sModule, $sController, $sAction, $sUsername]));
            }
        );

        $oSyntax = new Curly();
        $oSyntax->setCode(file_get_contents(PH7_PATH_SYS_MOD . 'hotornot/views/base/tpl/main/yes_no_buttons.inc.tpl'));
        $oSyntax->parse();
        ob_start();
        try {
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());
            $sHtml = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $oDocument = new DOMDocument();
        self::assertTrue($oDocument->loadHTML($sHtml));
        $oXPath = new DOMXPath($oDocument);
        $sAction = '//a[@id="hotornot_interested"]';
        self::assertSame(1.0, $oXPath->evaluate('count(' . $sAction . ')'));
        self::assertSame($sExpectedUrl, $oXPath->evaluate('string(' . $sAction . '/@href)'));
        self::assertSame($profile_action_label, $oXPath->evaluate('normalize-space(' . $sAction . ')'));
        self::assertSame('ArrowRight', $oXPath->evaluate('string(' . $sAction . '/@aria-keyshortcuts)'));
    }

    public static function destinations(): iterable
    {
        yield 'messaging enabled' => [true, true, '', 'Message', '/mail/main/compose/test-member'];
        yield 'member without messaging' => [false, true, '/@test-member', 'View profile', '/@test-member'];
        yield 'guest without messaging' => [
            false, false, '/signup?ref=rating&u=test-member', 'View profile', '/signup?ref=rating&u=test-member'
        ];
    }
}
