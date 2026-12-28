<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin\Inc\Classes;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/LaunchReadiness.php';

use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Server\Environment;
use PH7\Framework\Str\Str;
use PH7\LaunchReadiness;
use PH7\RegistrationCore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LaunchReadinessTest extends TestCase
{
    public function testCompleteProductionSiteReportsEveryCheckAsReady(): void
    {
        $oReadiness = new LaunchReadiness(
            'https://community.example/',
            false,
            Environment::PRODUCTION_MODE,
            DbConfig::ENABLED_SITE,
            'a-long-random-cron-secret'
        );

        $this->assertSame(
            [
                LaunchReadiness::HTTPS => true,
                LaunchReadiness::INSTALLER_REMOVED => true,
                LaunchReadiness::PRODUCTION_MODE => true,
                LaunchReadiness::SITE_ONLINE => true,
                LaunchReadiness::CRON_SECRET => true
            ],
            $oReadiness->checks()
        );
        $this->assertSame(5, $oReadiness->completedCount());
        $this->assertSame(5, $oReadiness->totalCount());
        $this->assertTrue($oReadiness->isComplete());
    }

    public function testSignupCheckFollowsTheMemberActivationSetting(): void
    {
        self::assertStringContainsString('without an activation link', LaunchReadiness::signupHelp(RegistrationCore::NO_ACTIVATION));
        self::assertStringContainsString('email link', LaunchReadiness::signupHelp(RegistrationCore::EMAIL_ACTIVATION));
        self::assertStringContainsString('approve the test account', LaunchReadiness::signupHelp(RegistrationCore::MANUAL_ACTIVATION));
        self::assertStringContainsString('SMS code', LaunchReadiness::signupHelp(RegistrationCore::SMS_ACTIVATION, true));
        self::assertStringContainsString('SMS verification is disabled', LaunchReadiness::signupHelp(RegistrationCore::SMS_ACTIVATION));
        self::assertStringContainsString('Registration settings', LaunchReadiness::signupHelp(0));
    }

    public function testMessagingCheckUsesTheStartingPlanPermissions(): void
    {
        $oPlan = (object)['name' => 'Starter'];
        foreach ([
            ['1', '1', 'compose a message and open the inbox'],
            ['0', '1', 'open the inbox but cannot compose'],
            ['1', '0', 'compose a message but cannot open the inbox'],
            ['0', '0', 'cannot compose a message or open the inbox']
        ] as [$sSend, $sRead, $sExpected]) {
            $oPlan->permissions = serialize(['send_mails' => $sSend, 'read_mails' => $sRead]);
            $sHelp = LaunchReadiness::messageHelp($oPlan);
            self::assertStringContainsString('Starter', $sHelp);
            self::assertStringContainsString($sExpected, $sHelp);
        }

        foreach ([
            false,
            (object)['name' => 'Incomplete'],
            (object)['name' => 'Broken', 'permissions' => 'invalid'],
            (object)['name' => 'Older', 'permissions' => serialize(['read_mails' => 1])],
            (object)['name' => 'Unknown', 'permissions' => serialize(['read_mails' => 'no', 'send_mails' => 1])]
        ] as $mPlan) {
            self::assertStringContainsString('check', LaunchReadiness::messageHelp($mPlan));
        }
    }

    public static function dashboardStatusProvider(): iterable
    {
        yield 'basic error' => [true, '', 'Server checks need attention'];
        yield 'unconfirmed job' => [false, '96h/Database <script>alert(2)</script>', 'Review scheduled jobs'];
        yield 'error and missing start' => [true, '24h/Birthday', 'Server checks need attention'];
        yield 'completed jobs' => [false, '', 'Server checks passed'];
        yield 'mail warning with completed jobs' => [false, '', 'Check email setup', true];
        yield 'mail and cron' => [false, '96h/Database', 'Review scheduled jobs', true];
        yield 'mail and basic error' => [true, '', 'Server checks need attention', true];
    }

    #[DataProvider('dashboardStatusProvider')]
    public function testDashboardReadinessReportsTheNextAction(
        bool $bServerError,
        string $sJobs,
        string $sStatus,
        bool $bMailReview = false
    ): void {
        $oSyntax = new Curly();
        $oSyntax->setCode(file_get_contents(
            PH7_PATH_SYS_MOD . 'admin123/views/base/tpl/main/launch_readiness.inc.tpl'
        ));
        $oSyntax->parse();

        $design = new class {
            public function url(string $sModule, string $sController, string $sAction): void
            {
                echo $sModule . '/' . $sController . '/' . $sAction;
            }
        };
        $launch_readiness_completed = 0;
        $launch_readiness_total = 1;
        $launch_needs_attention = $bServerError;
        $cron_runs_to_review = $sJobs;
        $email_needs_review = $bMailReview;
        $launch_readiness_checks = [[
            'is_complete' => false,
            'label' => 'Review <script>alert(1)</script>',
            'action_label' => 'Fix configuration',
            'action_url' => 'https://example.test/" onmouseover="alert(1)'
        ]];
        $launch_checklist_url = 'https://example.test/checklist';
        $str = new Str();

        ob_start();
        try {
            eval('?>' . $oSyntax->getParsedCode());
            $sHtml = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $oDocument = new \DOMDocument();
        $oDocument->loadHTML('<meta charset="UTF-8">' . $sHtml, LIBXML_NOERROR | LIBXML_NOWARNING);

        $this->assertSame(0, $oDocument->getElementsByTagName('script')->length);
        $iExpectedLinks = 3 + (int)($sJobs !== '') + (int)$bMailReview;
        $this->assertSame($iExpectedLinks, $oDocument->getElementsByTagName('a')->length);
        $this->assertSame(
            'admin123/info/launchreadiness',
            $oDocument->getElementsByTagName('a')->item(0)->getAttribute('href')
        );
        $this->assertStringContainsString($sStatus, $oDocument->textContent);
        $this->assertStringContainsString('0 of 1 setup checks complete.', $oDocument->textContent);
        if ($sJobs !== '') {
            $this->assertStringContainsString('Check the latest run for ' . $sJobs, $oDocument->textContent);
            $this->assertStringContainsString('Review scheduled jobs', $oDocument->textContent);
            $this->assertSame(
                'admin123/info/launchreadiness',
                $oDocument->getElementsByTagName('a')->item(2)->getAttribute('href')
            );
            $this->assertStringNotContainsString('Server checks passed', $oDocument->textContent);
        } else {
            $this->assertStringNotContainsString('Check the latest run', $oDocument->textContent);
        }
        if ($bMailReview) {
            $this->assertStringNotContainsString('Server checks passed', $oDocument->textContent);
            $oLinks = (new \DOMXPath($oDocument))->query('//a[normalize-space(.)="Check email setup"]');
            $this->assertSame(1, $oLinks->length);
            $this->assertSame('admin123/info/launchreadiness', $oLinks->item(0)->getAttribute('href'));
        } else {
            $this->assertStringNotContainsString('Check email setup', $oDocument->textContent);
        }
        $this->assertFalse($oDocument->getElementsByTagName('a')->item(1)->hasAttribute('onmouseover'));
        $this->assertSame(
            'https://example.test/" onmouseover="alert(1)',
            $oDocument->getElementsByTagName('a')->item(1)->getAttribute('href')
        );
        $this->assertSame(
            'launch-readiness-progress',
            $oDocument->getElementsByTagName('progress')->item(0)->getAttribute('aria-labelledby')
        );
    }

    #[DataProvider('incompleteConfigurationProvider')]
    public function testIncompleteConfigurationIsNotReportedAsReady(
        string $sSiteUrl,
        bool $bInstallerPresent,
        string $sEnvironment,
        string $sSiteStatus,
        string $sCronSecurityHash,
        string $sIncompleteCheck
    ): void {
        $oReadiness = new LaunchReadiness(
            $sSiteUrl,
            $bInstallerPresent,
            $sEnvironment,
            $sSiteStatus,
            $sCronSecurityHash
        );

        $aChecks = $oReadiness->checks();

        $this->assertFalse($aChecks[$sIncompleteCheck]);
        $this->assertSame(4, $oReadiness->completedCount());
        $this->assertFalse($oReadiness->isComplete());
    }

    public static function incompleteConfigurationProvider(): array
    {
        return [
            'HTTP site URL' => [
                'http://community.example/', false, Environment::PRODUCTION_MODE, DbConfig::ENABLED_SITE,
                'cron-secret', LaunchReadiness::HTTPS
            ],
            'invalid site URL' => [
                'not-a-url', false, Environment::PRODUCTION_MODE, DbConfig::ENABLED_SITE,
                'cron-secret', LaunchReadiness::HTTPS
            ],
            'installer still present' => [
                'https://community.example/', true, Environment::PRODUCTION_MODE, DbConfig::ENABLED_SITE,
                'cron-secret', LaunchReadiness::INSTALLER_REMOVED
            ],
            'development environment' => [
                'https://community.example/', false, 'development', DbConfig::ENABLED_SITE,
                'cron-secret', LaunchReadiness::PRODUCTION_MODE
            ],
            'maintenance mode' => [
                'https://community.example/', false, Environment::PRODUCTION_MODE, DbConfig::MAINTENANCE_SITE,
                'cron-secret', LaunchReadiness::SITE_ONLINE
            ],
            'blank cron secret' => [
                'https://community.example/', false, Environment::PRODUCTION_MODE, DbConfig::ENABLED_SITE,
                '   ', LaunchReadiness::CRON_SECRET
            ],
            'default cron secret' => [
                'https://community.example/', false, Environment::PRODUCTION_MODE, DbConfig::ENABLED_SITE,
                'change_this_secret_cron_word_by_yours', LaunchReadiness::CRON_SECRET
            ]
        ];
    }
}
