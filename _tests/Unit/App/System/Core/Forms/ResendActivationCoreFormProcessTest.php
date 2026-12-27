<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Core\Forms;

use PH7\DbTableName;
use PH7\Framework\Config\Config;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Registry\Registry;
use PH7\HtmlToText\Convert;
use PH7\RegistrationCore;
use PH7\ResendActivationCoreFormProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ResendActivationCoreFormProcessTest extends TestCase
{
    protected function setUp(): void
    {
        require PH7_PATH_FRAMEWORK . 'Layout/Form/Engine/PFBC/Form.class.php';
        class_alias(ActivationMailStub::class, 'PH7\Framework\Mail\Mail');
        require PH7_PATH_SYS . 'core/forms/processing/ResendActivationCoreFormProcess.php';

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_POST['mail'] = 'owner@example.test';
        Config::getInstance()->values['language.application']['timezone'] = 'UTC';
        Registry::getInstance()->site_name = 'Community';
        Registry::getInstance()->site_url = PH7_URL_ROOT;

        $oDb = new \ReflectionClass(Db::class);
        $oDb->getProperty('oInstance')->setValue(null, $oDb->newInstanceWithoutConstructor());
        $oPdo = new \PDO('sqlite::memory:');
        $oDb->getProperty('oDb')->setValue(null, $oPdo);
        foreach ([DbTableName::MEMBER, DbTableName::AFFILIATE] as $sTable) {
            $oPdo->exec("CREATE TABLE $sTable (email TEXT, username TEXT, firstName TEXT, hashValidation TEXT, active INTEGER)");
            $rStmt = $oPdo->prepare("INSERT INTO $sTable VALUES (?, ?, ?, ?, ?)");
            $rStmt->execute([$_POST['mail'], 'owner', 'Sam', $sTable . '-link', RegistrationCore::EMAIL_ACTIVATION]);
        }
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function testSharedAddressGetsTheLinkForTheRequestedAccount(): void
    {
        new ResendActivationCoreFormProcess(DbTableName::AFFILIATE);
        self::assertStringContainsString('/affiliate/account/activate/owner@example.test/affiliates-link"', ActivationMailStub::$sBody);
        self::assertStringNotContainsString('members-link', ActivationMailStub::$sBody);
        self::assertStringContainsString('/affiliate/account/activate/owner@example.test/affiliates-link', (new Convert(ActivationMailStub::$sBody))->getText());
        self::assertSame('owner@example.test', ActivationMailStub::$aInfo['to']);
        self::assertSame('Activate your affiliate account on Community', ActivationMailStub::$aInfo['subject']);

        new ResendActivationCoreFormProcess(DbTableName::MEMBER);
        self::assertStringContainsString('/user/account/activate/owner@example.test/members-link"', ActivationMailStub::$sBody);
        self::assertStringNotContainsString('affiliates-link', ActivationMailStub::$sBody);
        self::assertStringContainsString('/user/account/activate/owner@example.test/members-link', (new Convert(ActivationMailStub::$sBody))->getText());
        self::assertSame('Activate your member account on Community', ActivationMailStub::$aInfo['subject']);
    }

    public function testActiveAffiliateGetsNoMailEvenWhenTheMemberIsPending(): void
    {
        Db::getInstance()->exec('UPDATE affiliates SET active = ' . RegistrationCore::NO_ACTIVATION);

        new ResendActivationCoreFormProcess(DbTableName::AFFILIATE);

        self::assertFalse(isset(ActivationMailStub::$sBody));
        self::assertNotEmpty($_SESSION['pfbc']['form_resend_activation']['errors']);
    }
}

final class ActivationMailStub
{
    public static array $aInfo;
    public static string $sBody;

    public function send(array $aInfo, string $sBody): bool
    {
        self::$aInfo = $aInfo;
        self::$sBody = $sBody;

        return true;
    }
}
