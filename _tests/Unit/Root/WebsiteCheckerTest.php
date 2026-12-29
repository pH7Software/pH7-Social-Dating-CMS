<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7cms.com>
 * @copyright        (c) 2026, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Root
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

require_once dirname(PH7_PATH_PROTECTED) . '/WebsiteChecker.php';

use PH7\WebsiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class WebsiteCheckerTest extends TestCase
{
    private array $aServerBackup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aServerBackup = $_SERVER;
        putenv('PH7_CANONICAL_HOST');
        putenv('PH7_TRUST_PROXY_HEADERS');
    }

    public function testCheckPhpVersionDoesNotThrowOnSupportedRuntime(): void
    {
        $oChecker = new WebsiteChecker;
        $oChecker->checkPhpVersion();

        $this->addToAssertionCount(1);
    }

    public function testRequiredExtensionsMatchTheDeploymentManifest(): void
    {
        $aManifest = json_decode(file_get_contents(dirname(PH7_PATH_PROTECTED) . '/composer.json'), true);
        $aExpected = [];
        foreach (array_keys($aManifest['require']) as $sRequirement) {
            if (str_starts_with($sRequirement, 'ext-')) {
                $aExpected[] = substr($sRequirement, 4);
            }
        }
        $aActual = (new ReflectionClass(WebsiteChecker::class))->getConstant('REQUIRED_EXTENSIONS');
        sort($aExpected);
        sort($aActual);

        $this->assertSame($aExpected, $aActual);
    }

    public function testCheckPhpExtensionsAcceptsTheCompleteRuntime(): void
    {
        (new WebsiteChecker())->checkPhpExtensions();

        $this->addToAssertionCount(1);
    }

    public function testInstalledSiteExplainsMissingExtensionsBeforeLoadingConfiguration(): void
    {
        $sFixture = sys_get_temp_dir() . '/ph7-startup-' . bin2hex(random_bytes(8));
        mkdir($sFixture);
        copy(dirname(PH7_PATH_PROTECTED) . '/WebsiteChecker.php', $sFixture . '/WebsiteChecker.php');
        copy(dirname(PH7_PATH_PROTECTED) . '/index.php', $sFixture . '/index.php');
        file_put_contents($sFixture . '/_constants.php', '<?php throw new RuntimeException("CONFIG_MUST_NOT_RUN");');
        $sScript = 'namespace PH7; '
            . 'function extension_loaded($sExtension) { return $sExtension !== "pdo_mysql" && \extension_loaded($sExtension); } '
            . 'register_shutdown_function(function () { fwrite(STDERR, (string) http_response_code()); }); require $argv[1];';

        try {
            $rProcess = proc_open(
                [PHP_BINARY, '-r', $sScript, $sFixture . '/index.php'],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $aPipes
            );
            $this->assertIsResource($rProcess);
            fclose($aPipes[0]);
            $sOutput = stream_get_contents($aPipes[1]);
            $sError = stream_get_contents($aPipes[2]);
            fclose($aPipes[1]);
            fclose($aPipes[2]);
            $iExit = proc_close($rProcess);

            $this->assertSame(0, $iExit);
            $this->assertSame('503', $sError);
            $this->assertStringContainsString('required PHP extensions are missing:', $sOutput);
            $this->assertStringContainsString('pdo_mysql', $sOutput);
            $this->assertStringContainsString('for this website on PHP ' . PHP_VERSION, $sOutput);
            $this->assertStringContainsString('You do not need to reinstall', $sOutput);
            $this->assertStringNotContainsString('CONFIG_MUST_NOT_RUN', $sOutput);
            $this->assertStringNotContainsString($sFixture, $sOutput);
        } finally {
            foreach (['WebsiteChecker.php', 'index.php', '_constants.php'] as $sFile) {
                unlink($sFixture . '/' . $sFile);
            }
            rmdir($sFixture);
        }
    }

    public function testInstallFolderExistsInProjectRoot(): void
    {
        $this->assertTrue((new WebsiteChecker)->doesInstallFolderExist());
    }

    public function testPinnedAuthorityMarkerIsDetectedWithoutExecutingConfig(): void
    {
        $sChecker = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/WebsiteChecker.php');
        $sIndex = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/index.php');

        $this->assertIsString($sChecker);
        $this->assertIsString($sIndex);
        $this->assertStringContainsString('PH7_CANONICAL_AUTHORITY_PINNED', $sChecker);
        $this->assertStringContainsString('!$oSiteChecker->doesConfigPinCanonicalAuthority()', $sIndex);
    }

    public function testMissingConfigurationSeparatesRecoveryFromFreshSetup(): void
    {
        $sMessage = (new WebsiteChecker)->getNoConfigFoundMessage();

        self::assertStringContainsString('_constants.php', $sMessage);
        self::assertStringContainsString('backup', $sMessage);
        self::assertStringContainsString('keep the database intact', $sMessage);
        self::assertStringContainsString('separate empty database', $sMessage);
    }

    public function testInstallerRedirectNeverUsesRequestControlledPhpSelf(): void
    {
        $sChecker = file_get_contents(dirname(PH7_PATH_PROTECTED) . '/WebsiteChecker.php');

        $this->assertIsString($sChecker);
        $this->assertStringContainsString("header('Location: ' . self::INSTALL_FOLDER_NAME);", $sChecker);
        $this->assertStringNotContainsString("\$_SERVER['PHP_SELF']", $sChecker);
    }

    public function testDirectAccessGuardsDoNotPassHeaderReturnValueToExit(): void
    {
        $sProjectRoot = dirname(PH7_PATH_PROTECTED);

        foreach (['WebsiteChecker.php', '_install/data/configs/constants.php'] as $sRelativePath) {
            $sSource = file_get_contents($sProjectRoot . '/' . $sRelativePath);

            $this->assertIsString($sSource);
            $this->assertStringContainsString("if (!defined('PH7'))", $sSource);
            $this->assertStringNotContainsString("exit(header(", $sSource);
        }
    }

    #[DataProvider('phpVersionCompatibilityProvider')]
    public function testPhpVersionCompatibility(string $sPhpVersion, bool $bExpectedIncompatible): void
    {
        $oChecker = new WebsiteChecker;
        $oReflection = new ReflectionClass(WebsiteChecker::class);
        $oMethod = $oReflection->getMethod('isIncompatiblePhpVersion');

        $this->assertSame($bExpectedIncompatible, $oMethod->invoke($oChecker, $sPhpVersion));
    }

    public static function phpVersionCompatibilityProvider(): array
    {
        return [
            'below minimum' => ['8.2.99', true],
            'minimum' => ['8.3.0', false],
            'latest supported branch' => ['8.5.99', false],
            'first unsupported branch' => ['8.6.0', true]
        ];
    }

    public function testRequestAuthorityUsesServerNameInsteadOfRequestHost(): void
    {
        $_SERVER['SERVER_NAME'] = 'community.example.com';
        $_SERVER['HTTP_HOST'] = 'attacker.example';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['HTTP_X_FORWARDED_SSL'] = 'on';

        (new WebsiteChecker())->normalizeRequestAuthority();

        $this->assertSame('community.example.com', $_SERVER['HTTP_HOST']);
        $this->assertArrayNotHasKey('HTTP_X_FORWARDED_PROTO', $_SERVER);
        $this->assertArrayNotHasKey('HTTP_X_FORWARDED_SSL', $_SERVER);
    }

    public function testLegacyIpv6AuthorityKeepsItsNonStandardServerPort(): void
    {
        $_SERVER['SERVER_NAME'] = '[::1]';
        $_SERVER['SERVER_PORT'] = '8097';
        $_SERVER['HTTP_HOST'] = 'attacker.example';

        (new WebsiteChecker())->normalizeRequestAuthority();

        $this->assertSame('[::1]:8097', $_SERVER['HTTP_HOST']);
    }

    public function testExplicitCanonicalHostSupportsTrustedProxyDeployments(): void
    {
        putenv('PH7_CANONICAL_HOST=community.example.com:8443');
        putenv('PH7_TRUST_PROXY_HEADERS=1');
        $_SERVER['SERVER_NAME'] = 'php';
        $_SERVER['HTTP_HOST'] = 'attacker.example';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['SERVER_PORT'] = '8080';

        (new WebsiteChecker())->normalizeRequestAuthority();

        $this->assertSame('community.example.com:8443', $_SERVER['HTTP_HOST']);
        $this->assertSame('8443', $_SERVER['SERVER_PORT']);
        $this->assertSame('https', $_SERVER['HTTP_X_FORWARDED_PROTO']);
    }

    public function testCanonicalHttpsHostDoesNotInheritAProxyBackendPort(): void
    {
        putenv('PH7_CANONICAL_HOST=community.example.com');
        putenv('PH7_TRUST_PROXY_HEADERS=1');
        $_SERVER['SERVER_NAME'] = 'php';
        $_SERVER['SERVER_PORT'] = '8080';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';

        (new WebsiteChecker())->normalizeRequestAuthority();

        $this->assertSame('community.example.com', $_SERVER['HTTP_HOST']);
        $this->assertSame('443', $_SERVER['SERVER_PORT']);
    }

    public function testInvalidExplicitCanonicalHostIsRejected(): void
    {
        putenv("PH7_CANONICAL_HOST=example.com\r\nX-Test: injected");

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PH7_CANONICAL_HOST');

        (new WebsiteChecker())->normalizeRequestAuthority();
    }

    public function testInvalidServerNameWithoutCanonicalOverrideIsRejected(): void
    {
        $_SERVER['SERVER_NAME'] = '_';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('canonical ServerName');

        (new WebsiteChecker())->normalizeRequestAuthority();
    }

    #[DataProvider('invalidCanonicalPortProvider')]
    public function testInvalidExplicitCanonicalPortIsRejected(string $sHost): void
    {
        putenv('PH7_CANONICAL_HOST=' . $sHost);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PH7_CANONICAL_HOST');

        (new WebsiteChecker())->normalizeRequestAuthority();
    }

    public static function invalidCanonicalPortProvider(): array
    {
        return [
            'zero' => ['example.com:0'],
            'too high' => ['example.com:65536']
        ];
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->aServerBackup;
        putenv('PH7_CANONICAL_HOST');
        putenv('PH7_TRUST_PROXY_HEADERS');

        parent::tearDown();
    }
}
