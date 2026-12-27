<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\Framework\Config\Config;
use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Str\Str;
use PH7\ProfileBaseController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class StoredContentOutputTest extends TestCase
{
    protected function setUp(): void
    {
        define('PH7_DOMAIN_COOKIE', 'localhost');
        define('PH7_PATH_STATIC', dirname(PH7_PATH_PROTECTED) . '/static/');
        define('PH7_PATH_TPL', dirname(PH7_PATH_PROTECTED) . '/templates/themes/');
        define('PH7_ADMIN_USERNAME', 'admin');
        define('PH7_ADMIN_ID', 0);
        define('PH7_GHOST_ID', 1);

        Config::getInstance()->values['cache']['enable.general.cache'] = false;
        $oPdo = new \PDO('sqlite::memory:');
        $oPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $oPdo->exec('CREATE TABLE ph7_settings (settingName TEXT, settingValue TEXT)');
        $oPdo->exec("INSERT INTO ph7_settings VALUES ('banWordReplace', '***')");
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $oPdo);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');
    }

    #[DataProvider('profileProvider')]
    public function testStoredProfileDescriptionIsSanitizedAtReadTime(string $sModule, string $sClass, string $sContent): void
    {
        require_once PH7_PATH_SYS_MOD . $sModule . '/controllers/' . $sClass . '.php';

        $oController = (new \ReflectionClass('PH7\\' . $sClass))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($oController, 'str'))->setValue($oController, new Str());
        $aData = (new \ReflectionMethod(ProfileBaseController::class, 'getFilteredData'))->invoke(
            $oController,
            (object)['birthDate' => '1990-01-01'],
            (object)['description' => $sContent]
        );

        $oDocument = $this->parseHtml($aData['description']);
        $this->assertSame(0, (new \DOMXPath($oDocument))->query('//script|//svg|//iframe|//@onerror|//@onload|//@onclick|//@style')->length);
        $this->assertStringNotContainsString('javascript:', strtolower($aData['description']));
        $this->assertStringContainsString('Hello', $oDocument->textContent);
        $this->assertStringContainsString('<strong>Hello</strong>', $aData['description']);

        // Both controllers must pass the filtered value to their base/premium views.
        $sController = file_get_contents(PH7_PATH_SYS_MOD . $sModule . '/controllers/' . $sClass . '.php');
        $this->assertStringContainsString('$aData = $this->getFilteredData($oUser, $oFields);', $sController);
        $this->assertStringContainsString('$this->view->description = nl2br($aData[\'description\']);', $sController);
    }

    public static function profileProvider(): array
    {
        $aCases = [];
        foreach (['user' => 'ProfileController', 'cool-profile-page' => 'MainController'] as $sModule => $sClass) {
            foreach (self::payloads() as $sName => $sPayload) {
                $aCases[$sModule . ': ' . $sName] = [$sModule, $sClass, '<strong>Hello</strong>' . $sPayload];
            }
        }

        return $aCases;
    }

    public function testProfileCustomUrlValuesRemainLinkable(): void
    {
        $aTemplates = [
            '_protected/app/system/modules/cool-profile-page/views/base/tpl/main/index.tpl',
            '_protected/app/system/modules/cool-profile-page/views/premium/tpl/main/index.tpl',
            '_protected/app/system/modules/user/views/base/tpl/profile/index.tpl'
        ];

        foreach ($aTemplates as $sTemplate) {
            $sContents = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/' . $sTemplate);
            $this->assertIsString($sContents);
            $this->assertStringContainsString('filter_var($val, FILTER_VALIDATE_URL)', $sContents);
        }
    }

    #[DataProvider('messageProvider')]
    public function testStoredMessageIsEscapedInMemberAndAdminLists(
        bool $bAdmin,
        string $sContent,
        string $sExpectedText,
        string $sTitle = 'Hello',
        string $sExpectedSubject = 'Hello',
        ?string $sExpectedPreview = null,
        string $sFolder = 'inbox',
        string $sTrash = '',
        int $iSender = 3,
        ?string $sUsername = 'sender'
    ): void {
        require_once PH7_PATH_SYS_MOD . 'mail/models/MailModel.php';

        $aVariables = [
            'error' => '',
            'is_admin_auth' => $bAdmin,
            'is_user_auth' => !$bAdmin,
            'member_id' => $sFolder === 'outbox' ? $iSender : 2,
            'mailbox_type' => $bAdmin ? \PH7\MailModel::ALL : constant('PH7\\MailModel::' . strtoupper($sFolder)),
            'csrf_token' => 'test-token',
            'msgs' => [(object)[
                'messageId' => 1,
                'username' => $sUsername,
                'firstName' => $sUsername === null ? null : 'Sender',
                'title' => $sTitle,
                'message' => $sContent,
                'sender' => $iSender,
                'recipient' => 2,
                'trash' => $sTrash,
                'status' => 0,
                'sendDate' => '2026-01-01 12:00:00'
            ]],
            'design' => new class {
                public function url(...$aParts): void
                {
                    echo '/test-message/' . ($aParts[1] === 'admin' ? 'admin/' : '') . $aParts[2];
                }
            },
            'avatarDesign' => new class {
                public function get(...$aParts): void
                {
                    echo '<span data-avatar-username="' . htmlspecialchars($aParts[0], ENT_QUOTES, 'UTF-8') . '">Sender</span>';
                }
            },
            'designSecurity' => new class {
                public function inputToken(string $sName): void
                {
                    echo '<input type="hidden" name="security_token" value="' . $sName . '-test">';
                }
            }
        ];
        $sOutput = $this->renderTemplate('list.inc.tpl', $aVariables);
        $oXPath = new \DOMXPath($this->parseHtml($sOutput));

        $this->assertSame(0, $oXPath->query('//script|//svg|//iframe|//img|//@onerror|//@onload')->length);
        $this->assertSame(0, $oXPath->query('//div[@class="message"]/*|//div[@id="divShow_1"]/*')->length);
        $this->assertSame(1, $oXPath->query('//div[@class="message"]')->length);
        $this->assertSame($sExpectedPreview ?? $sExpectedText, $oXPath->query('//div[@class="message"]')->item(0)->textContent);
        $this->assertSame($sExpectedSubject, $oXPath->query('//div[@class="subject"]')->item(0)->textContent);
        $this->assertSame(
            'Select message: ' . $sExpectedSubject,
            $oXPath->query('//input[@name="action[]"]')->item(0)->getAttribute('aria-label')
        );
        $this->assertSame(
            1,
            $oXPath->query('//input[@name="all_action"][@aria-label="Select all messages"]')->length
        );

        $iCorrespondent = $sFolder === 'outbox' ? 2 : $iSender;
        $bCanReply = $iCorrespondent > 1 && $iSender !== 2 && $sUsername !== null && $sUsername !== 'admin';
        $this->assertSame($bCanReply ? 1 : 0, $oXPath->query('//div[@class="action"]/a[normalize-space()="Reply"]')->length);
        $sAvatarUsername = $iCorrespondent === 0 ? 'admin' : ($sUsername ?? '');
        $this->assertSame($sAvatarUsername, $oXPath->evaluate('normalize-space(//div[@class="correspondent"]/text()[1])'));
        $this->assertSame($sAvatarUsername, $oXPath->query('//*[@data-avatar-username]')->item(0)->getAttribute('data-avatar-username'));

        $sAction = $bAdmin || $sFolder !== 'inbox' ? 'setdelete' : 'settrash';
        $oAction = $oXPath->query('//div[@class="action"]/button[@type="submit"][@name="id"][@value="1"][@formaction="/test-message/' . ($bAdmin ? 'admin/' : '') . $sAction . '"]')->item(0);
        $this->assertNotNull($oAction);
        $this->assertSame(($sAction === 'setdelete' ? 'Delete' : 'Trash') . ': ' . $sExpectedSubject, $oAction->getAttribute('aria-label'));
        $this->assertSame(1, $oXPath->query('//form[@method="post"]//input[@name="security_token"][@value="mail_action-test"]')->length);
        $this->assertSame(0, $oXPath->query('//div[@class="action"]//a[starts-with(@href, "javascript:")]')->length);
        $this->assertSame($bAdmin || $sFolder !== 'trash' ? 0 : 1, $oXPath->query('//div[@class="action"]/button[@name="id"][@value="1"][@formaction="/test-message/setrestore"]')->length);

        if ($bAdmin) {
            $this->assertSame(1, $oXPath->query('//div[@class="content"]/a[@href="#divShow_1"]')->length);
            $this->assertSame(0, $oXPath->query('//div[@class="action"]/button[normalize-space()="Restore"]')->length);
            $oMessage = $oXPath->query('//div[@id="divShow_1"]')->item(0);
            $this->assertNotNull($oMessage);
            $this->assertSame($sExpectedText, $oMessage->textContent);
        } else {
            $this->assertSame('/test-message/' . $sFolder, $oXPath->query('//a[@class="content"]')->item(0)->getAttribute('href'));
            $this->assertSame($sFolder === 'trash' ? 1 : 0, $oXPath->query('//div[@class="action"]/button[normalize-space()="Restore"]')->length);
            $this->assertSame($sFolder === 'inbox' ? 1 : 0, $oXPath->query('//div[@class="action"]/button[normalize-space()="Trash"]')->length);
            $this->assertSame($sFolder === 'trash' ? 1 : 0, $oXPath->query('//button[@formaction="/test-message/setrestoreall"]')->length);
            $this->assertSame(0, $oXPath->query('//a[@class="content"]/@onclick')->length);
            require_once PH7_PATH_FRAMEWORK . 'Layout/Form/Engine/PFBC/Form.class.php';
            $aVariables['msg'] = $aVariables['msgs'][0];
            $oDetail = new \DOMXPath($this->parseHtml($this->renderTemplate('main/msg.inc.tpl', $aVariables)));
            $this->assertSame($sFolder === 'outbox' ? 'Recipient:' : 'Author:', $oDetail->query('//dt')->item(0)->textContent);
            $this->assertSame($bCanReply ? 1 : 0, $oDetail->query('//a[normalize-space()="Reply"]')->length);
            $this->assertSame($sAvatarUsername, $oDetail->query('//*[@data-avatar-username]')->item(0)->getAttribute('data-avatar-username'));
            $this->assertSame(0, $oDetail->query('//dd[3]/*')->length);
            $this->assertSame($sContent, $oDetail->query('//dd')->item(2)->textContent);
            $this->assertSame($sFolder !== 'outbox' && $iSender > 1 && $iSender !== 2 ? 1 : 0, $oDetail->query('//a[normalize-space()="Report message"]')->length);
            $this->assertSame($sFolder === 'trash' ? 1 : 0, $oDetail->query('//button[normalize-space()="Move to Inbox"]|//input[@value="Move to Inbox"]')->length);
        }
    }

    public static function messageProvider(): array
    {
        $aCases = [];
        $aExpected = [
            'svg_event' => '',
            'image_event' => '',
            'script' => 'alert(1)',
            'encoded_scheme' => 'link',
            'encoded_markup' => '<img src=x onerror=alert(1)>'
        ];
        foreach ([false, true] as $bAdmin) {
            foreach (self::payloads() as $sName => $sPayload) {
                $aCases[($bAdmin ? 'admin: ' : 'member: ') . $sName] = [$bAdmin, 'Hello' . $sPayload, 'Hello' . $aExpected[$sName]];
            }
        }

        $sPrefix = str_repeat('你', 49);
        $sTitle = str_repeat('é', 29) . '界末';
        foreach ([false, true] as $bAdmin) {
            $aCases[($bAdmin ? 'admin: ' : 'member: ') . 'Unicode preview'] = [
                $bAdmin, $sPrefix . '&amp;後', $sPrefix . '&後',
                $sTitle, str_repeat('é', 29) . '界', $sPrefix . '&'
            ];
            $aCases[($bAdmin ? 'admin: ' : 'member: ') . 'encoded subject'] = [
                $bAdmin, 'Message', 'Message',
                '&quot;Hello&quot; &amp; bye', '"Hello" & bye'
            ];
        }

        $aCases['recipient: recipient trash flag'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'trash', 'recipient'];
        $aCases['admin: both trash flags'] = [true, 'Message', 'Message', 'Hello', 'Hello', null, 'trash', 'sender,recipient'];
        $aCases['recipient: both trash flags'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'trash', 'sender,recipient'];
        $aCases['sender: both trash flags'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'outbox', 'sender,recipient'];
        $aCases['sender: sender trash flag'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'outbox', 'sender'];
        $aCases['legacy self-addressed trash'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'trash', 'sender,recipient', 2];
        $aCases['legacy self-addressed inbox'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'inbox', '', 2];

        $aCases['administrator message'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'inbox', '', 0, null];
        $aCases['deleted member message'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'inbox', '', 4, null];
        $aCases['ghost message'] = [false, 'Message', 'Message', 'Hello', 'Hello', null, 'trash', 'recipient', 1, 'ghost'];

        return $aCases;
    }

    public function display(string $sTemplate, string $sDirectory): void
    {
        // Pagination does not consume message content; leave only that include out.
        $this->assertSame('page_nav.inc.tpl', $sTemplate);
    }

    private static function payloads(): array
    {
        return [
            'svg_event' => '<svg onload="alert(1)"></svg>',
            'image_event' => '<img src="x" onerror="alert(1)">',
            'script' => '<script>alert(1)</script>',
            'encoded_scheme' => '<a href="jav&#x61;script:alert(1)">link</a>',
            'encoded_markup' => '&lt;img src=x onerror=alert(1)&gt;'
        ];
    }

    private function parseHtml(string $sHtml): \DOMDocument
    {
        $oDocument = new \DOMDocument();
        $oDocument->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $sHtml . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING);

        return $oDocument;
    }

    private function renderTemplate(string $sTemplate, array $aVariables): string
    {
        $oSyntax = new Curly();
        $oSyntax->setCode(file_get_contents(PH7_PATH_SYS_MOD . 'mail/views/base/tpl/' . $sTemplate));
        $oSyntax->parse();
        extract($aVariables, EXTR_SKIP);
        ob_start();
        try {
            // Only trusted, repository-owned template code is evaluated, never a payload.
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());

            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
