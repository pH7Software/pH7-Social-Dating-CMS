<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\User\Controller;

use PH7\Framework\Mvc\Request\Http;
use PH7\SignupController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SignupProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        class_alias(SignupControllerStub::class, 'PH7\Controller');
        class_alias(SignupSettingsStub::class, 'PH7\Framework\Mvc\Model\DbConfig');
        class_alias(SignupDesignStub::class, 'PH7\UserDesignCoreModel');
        class_alias(SignupDesignStub::class, 'PH7\AvatarDesignCore');
        require PH7_PATH_SYS_MOD . 'user/controllers/SignupController.php';
    }

    public function testCustomSignupHeadingsRenderAsPlainText(): void
    {
        SignupSettingsStub::$aHeadings = ['signupTitle' => 'Friends & neighbours', 'signupHeading' => 'Welcome <back>'];
        $oController = new SignupController();
        $oController->step1();

        self::assertStringContainsString('Friends &amp; neighbours', $oController->view->h1_title);
        self::assertSame('Welcome &lt;back&gt;', $oController->view->signup_heading);
    }

    #[DataProvider('photoSettings')]
    public function testOnlyRequiredStepsCountTowardsCompletion(bool $bRequired, array $aPercentages): void
    {
        SignupSettingsStub::$bRequired = $bRequired;

        foreach ($aPercentages as $iIndex => $iPercentage) {
            $iStep = $iIndex + 1;
            $oController = new SignupController();
            $oController->{'step' . $iStep}();
            $oView = $oController->view;
            self::assertSame($bRequired, $oView->is_photo_required);
            self::assertSame($iStep, $oView->progressbar_step);
            self::assertSame(count($aPercentages), $oView->progressbar_total_steps);
            self::assertSame($iPercentage, $oView->progressbar_percentage);
        }

        if (!$bRequired) {
            $oController = new SignupController();
            $oController->step4();
            self::assertFalse($oController->view->is_photo_required);
            self::assertFalse(isset($oController->view->progressbar_step));
        }
    }

    public static function photoSettings(): array
    {
        return [
            'optional photo' => [false, [33, 66, 100]],
            'required photo' => [true, [25, 50, 75, 100]]
        ];
    }
}

class SignupControllerStub
{
    public \stdClass $view;
    public \stdClass $registry;
    public Http $httpRequest;
    public SignupDesignStub $design;

    public function __construct()
    {
        $this->view = new \stdClass();
        $this->registry = (object)['module' => 'user'];
        $this->httpRequest = new Http();
        $this->design = new SignupDesignStub();
    }

    public function output(): void
    {
    }
}

final class SignupDesignStub
{
    public function addCss(string $sPath, string $sFile): void
    {
    }
}

final class SignupSettingsStub
{
    public static bool $bRequired = false;

    /** @var array<string, string> */
    public static array $aHeadings = [];

    public static function getLanguageSetting(string $sName): string
    {
        return self::$aHeadings[$sName] ?? '';
    }

    public static function getSetting(string $sName): string
    {
        return $sName === 'requireRegistrationAvatar' && self::$bRequired ? '1' : '0';
    }
}
