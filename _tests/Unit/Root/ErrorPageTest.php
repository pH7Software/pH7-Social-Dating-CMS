<?php

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Registry\Registry;
use PH7\Framework\Str\Str;
use PHPUnit\Framework\TestCase;

final class ErrorPageTest extends TestCase
{
    public function testMissingPageHasOneHeadingAndGuestActions(): void
    {
        $sGuest = $this->render('Page Not Found');
        self::assertSame(1, substr_count($sGuest, '<h1'));
        self::assertStringContainsString('404', $sGuest);
        self::assertStringContainsString('href="/community/"', $sGuest);
        self::assertStringContainsString('user/main/login', $sGuest);
        self::assertStringContainsString('user/signup/step1', $sGuest);

        $sMember = $this->render('That message was not found.', true);
        self::assertStringContainsString('That message was not found.', $sMember);
        self::assertStringNotContainsString('recovery-links', $sMember);
    }

    public function testOtherErrorsKeepTheirOwnMessage(): void
    {
        $sHtml = $this->render('');
        self::assertStringContainsString('Example error', $sHtml);
        self::assertStringNotContainsString('404', $sHtml);
        self::assertStringNotContainsString('recovery-actions', $sHtml);
    }

    private function render(string $not_found_title, bool $is_user_auth = false): string
    {
        Registry::getInstance()->lang = [];
        $oSyntax = new Curly();
        $oSyntax->setCode(file_get_contents(dirname(PH7_PATH_PROTECTED) . '/templates/themes/base/tpl/error.inc.tpl'));
        $oSyntax->parse();
        $url_root = '/community/';
        $is_aff_auth = $is_admin_auth = false;
        $error_desc = 'Example error';
        $str = new Str();
        $design = new class {
            public function url(string ...$aParts): void
            {
                echo implode('/', $aParts);
            }
        };

        ob_start();
        try {
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());

            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
