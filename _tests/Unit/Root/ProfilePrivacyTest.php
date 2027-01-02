<?php

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PDO;
use PH7\Framework\Config\Config;
use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\PH7Tpl;
use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Mvc\Router\FrontController;
use PH7\Framework\Session\Session;
use PH7\Framework\Str\Str;
use PH7\PrivacyCore;
use PH7\ProfileBaseController;
use PH7\UserCoreModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ProfilePrivacyTest extends TestCase
{
    public function testBothProfileThemesCompileWithThePrivacyGuard(): void
    {
        foreach (['base', 'premium'] as $sTheme) {
            $sFile = PH7_PATH_SYS_MOD . "cool-profile-page/views/$sTheme/tpl/main/index.tpl";
            $oSyntax = new Curly();
            $oSyntax->setCode(file_get_contents($sFile));
            $oSyntax->parse();
            $sCode = $oSyntax->getParsedCode();
            self::assertNotEmpty(token_get_all('<?php namespace PH7; ?>' . $sCode, TOKEN_PARSE));
        }
    }

    public function testOnlyNonImpersonatingAdministratorsCanBypassProfilePrivacy(): void
    {
        $oSession = new Session();
        $oSession->remove('login_user_as');
        self::assertFalse(PrivacyCore::canBypassProfilePrivacy(false));
        self::assertTrue(PrivacyCore::canBypassProfilePrivacy(true));
        self::assertTrue(PrivacyCore::canViewProfile(PrivacyCore::ONLY_ME, 42, 0, true));

        $oSession->set('login_user_as', 42);
        self::assertFalse(PrivacyCore::canBypassProfilePrivacy(true));
        self::assertFalse(PrivacyCore::canViewProfile(PrivacyCore::ONLY_ME, 42, 0, true));
    }

    protected function setUp(): void
    {
        define('PH7_DOMAIN_COOKIE', 'localhost');
        define('PH7_PATH_TPL', dirname(PH7_PATH_PROTECTED) . '/templates/themes/');
        $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
        Config::getInstance()->values['cache']['enable.general.cache'] = false;
        $oDb = new PDO('sqlite::memory:');
        $oDb->exec('CREATE TABLE ph7_settings (settingName TEXT, settingValue TEXT)');
        $oDb->exec('CREATE TABLE ph7_admins (profileId INTEGER PRIMARY KEY, ban INTEGER NOT NULL DEFAULT 0)');
        $oDb->exec('INSERT INTO ph7_admins (profileId, ban) VALUES (1, 0)');
        (new ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new ReflectionProperty(Db::class, 'oDb'))->setValue(null, $oDb);
        (new ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');
    }

    #[DataProvider('visibilityCases')]
    public function testProfileVisibility(
        ?string $sVisibility,
        bool $bLoggedIn,
        int $iVisitor,
        bool $bAllowed,
        bool $bAdmin = false,
        bool $bImpersonating = false
    ): void {
        if ($bAdmin) {
            $_SERVER['HTTP_USER_AGENT'] = 'profile-test';
            $oSession = new Session();
            $oSession->set('admin_id', 1);
            $oSession->set('admin_http_user_agent', $_SERVER['HTTP_USER_AGENT']);
            if ($bImpersonating) {
                $oSession->set('login_user_as', 1);
            }
        }

        require_once PH7_PATH_SYS_MOD . 'cool-profile-page/controllers/MainController.php';
        $oController = $this->getMockBuilder(\PH7\MainController::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['addCssFiles', 'addAdditionalAssetFiles'])
            ->getMock();
        $oView = $this->getMockBuilder(PH7Tpl::class)->disableOriginalConstructor()->onlyMethods(['display'])->getMock();
        $oModel = $this->createMock(UserCoreModel::class);
        $oPrivacy = (object)['privacyProfile' => $sVisibility, 'searchProfile' => PrivacyCore::YES, 'userSaveViews' => PrivacyCore::NO];
        $iReads = $bAllowed && $bLoggedIn ? 2 : 1;
        $oModel->expects($this->exactly($bAdmin && !$bImpersonating ? 0 : $iReads))
            ->method('getPrivacySetting')->willReturn($sVisibility === null ? false : $oPrivacy);
        $aDependencies = [
            'view' => $oView,
            'oUserModel' => $oModel,
            'str' => new Str(),
            'iProfileId' => 42,
            'iVisitorId' => $iVisitor,
            'bUserAuth' => $bLoggedIn
        ];
        foreach ($aDependencies as $sProperty => $mValue) {
            (new ReflectionProperty($oController, $sProperty))->setValue($oController, $mValue);
        }

        $oUser = (object)['username' => 'alex'];
        if ($bAllowed) {
            $this->assertTrue((new ReflectionMethod(ProfileBaseController::class, 'checkProfilePrivacy'))
                ->invoke($oController, $oUser));
            $this->assertEmpty($oView->pOH_not_found);

            return;
        }

        $oFront = (new ReflectionClass(FrontController::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(FrontController::class, 'oInstance'))->setValue(null, $oFront);
        (new ReflectionProperty($oFront, 'oConfig'))->setValue($oFront, Config::getInstance());
        $oModel->expects($this->once())->method('readProfile')->with(42)->willReturn($oUser);
        $oModel->expects($this->never())->method('getBackground');
        $oModel->expects($this->never())->method('getInfoFields');
        $oView->expects($this->once())->method('display');

        $oController->index();

        $this->assertSame(403, http_response_code());
        $this->assertSame(1, $oView->pOH_not_found);
        $this->assertNotEmpty($oView->error_desc);
        $this->assertSame('', $oView->getVar('first_name'));
        $this->assertSame('', $oView->getVar('image_social_meta_tag'));
    }

    public static function visibilityCases(): array
    {
        return [
            'administrator' => [PrivacyCore::ONLY_ME, false, 0, true, true],
            'administrator acting as another member' => [PrivacyCore::ONLY_ME, true, 7, false, true, true],
            'public guest' => [PrivacyCore::ALL, false, 0, true],
            'members only guest' => [PrivacyCore::ONLY_USERS, false, 0, false],
            'members only member' => [PrivacyCore::ONLY_USERS, true, 7, true],
            'private owner' => [PrivacyCore::ONLY_ME, true, 42, true],
            'private other member' => [PrivacyCore::ONLY_ME, true, 7, false],
            'private guest' => [PrivacyCore::ONLY_ME, false, 0, false],
            'expired session' => [PrivacyCore::ONLY_ME, false, 42, false],
            'missing settings' => [null, false, 0, false],
            'unknown visibility' => ['unknown', true, 7, false]
        ];
    }
}
