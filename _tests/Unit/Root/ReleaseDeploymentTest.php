<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Test / Unit / Root
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use Composer\Semver\Semver;
use DOMDocument;
use DOMElement;
use PH7\Framework\Core\Kernel;
use PH7\Framework\Security\Version;
use PHPUnit\Framework\TestCase;

final class ReleaseDeploymentTest extends TestCase
{
    public function testReleaseLocksAreIncludedAndInstallerDependencyIsConstrained(): void
    {
        $sAttributes = $this->readFile('.gitattributes');
        $aComposer = json_decode($this->readFile('composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $aInstallerComposer = json_decode(
            $this->readFile('_install/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $aInstallerLock = json_decode(
            $this->readFile('_install/composer.lock'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $aInstallerPackages = array_column($aInstallerLock['packages'], null, 'name');

        $this->assertStringNotContainsString('composer.lock export-ignore', $sAttributes);
        $sSmartyConstraint = $aInstallerComposer['require']['smarty/smarty'];
        $sSmartyVersion = ltrim($aInstallerPackages['smarty/smarty']['version'], 'v');

        $this->assertTrue(
            Semver::satisfies($sSmartyVersion, $sSmartyConstraint),
            sprintf('Locked Smarty %s does not satisfy %s.', $sSmartyVersion, $sSmartyConstraint)
        );
        $this->assertSame(
            '@php _protected/app/includes/InstallerDependencies.php',
            $aComposer['scripts']['install-installer-dependencies']
        );
        $this->assertContains('@install-installer-dependencies', $aComposer['scripts']['post-install-cmd']);
        $this->assertContains('@install-installer-dependencies', $aComposer['scripts']['post-update-cmd']);
    }

    public function testRuntimeVersionIsSynchronizedWithInstaller(): void
    {
        $sFramework = $this->readFile('_protected/framework/Security/Version.class.php');
        $sInstaller = $this->readFile('_install/library/Controller.class.php');

        $this->assertSame(
            1,
            preg_match("/KERNEL_VERSION = '([^']+)'/", $sFramework, $aFrameworkVersion)
        );
        $this->assertSame(
            1,
            preg_match("/SOFTWARE_VERSION = '([^']+)'/", $sInstaller, $aInstallerVersion)
        );
        $this->assertSame($aFrameworkVersion[1], $aInstallerVersion[1]);
        $this->assertSame($aFrameworkVersion[1], Kernel::SOFTWARE_VERSION);
        $this->assertSame(Version::KERNEL_VERSION_NAME, Kernel::SOFTWARE_VERSION_NAME);
        $this->assertSame(Version::KERNEL_BUILD, Kernel::SOFTWARE_BUILD);
    }

    public function testPhp83ThroughPhp86AreSupportedAcrossComposerAndRuntimeChecks(): void
    {
        $aComposer = json_decode($this->readFile('composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $aInstallerComposer = json_decode(
            $this->readFile('_install/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame('>=8.3 <8.7', $aComposer['require']['php']);
        $this->assertSame('8.3.0', $aComposer['config']['platform']['php']);
        $this->assertSame('>=8.3 <8.7', $aInstallerComposer['require']['php']);
        $this->assertStringContainsString(
            "PH7_REQUIRED_SERVER_VERSION', '8.3.0'",
            $this->readFile('_install/constants.php')
        );
        $this->assertStringContainsString(
            "PH7_MAX_SERVER_VERSION', '8.7.0'",
            $this->readFile('_install/constants.php')
        );
        $this->assertStringContainsString(
            "REQUIRED_SERVER_VERSION = '8.3.0'",
            $this->readFile('WebsiteChecker.php')
        );
        $this->assertStringContainsString(
            "MAX_SERVER_VERSION = '8.7.0'",
            $this->readFile('WebsiteChecker.php')
        );

        $this->assertStringContainsString(
            "php-version: '8.3'",
            $this->readFile('.github/workflows/composer.yml')
        );

        foreach (['phpstan.yml', 'test.yml'] as $sWorkflow) {
            $sWorkflowContents = $this->readFile('.github/workflows/' . $sWorkflow);
            $this->assertStringContainsString("'8.3'", $sWorkflowContents, $sWorkflow);
            $this->assertStringContainsString("'8.6'", $sWorkflowContents, $sWorkflow);
            $this->assertStringNotContainsString("'8.2'", $sWorkflowContents, $sWorkflow);
        }

        $this->assertStringContainsString(
            "php-version: '8.3'",
            $this->readFile('.github/workflows/validate-installer.yml')
        );
    }

    public function testPublishedReleaseGuidesAreSynchronized(): void
    {
        $sReadme = $this->readFile('README.md');
        $sQuickStart = $this->readFile('docs/QUICK_START.md');
        $sVersion = Version::KERNEL_VERSION;
        $sReleaseUrl = "releases/download/v{$sVersion}/pH7Builder-v{$sVersion}.zip";
        $this->assertStringContainsString('[Quick Start](docs/QUICK_START.md)', $sReadme);
        $this->assertStringContainsString("This guide covers pH7Builder {$sVersion}", $sQuickStart);
        $this->assertStringContainsString($sReleaseUrl, $sQuickStart);
        $this->assertStringContainsString("--branch v{$sVersion}", $sQuickStart);
        $this->assertStringContainsString(
            "ph7software/ph7builder:{$sVersion}",
            $sQuickStart
        );
        $this->assertStringContainsString(
            "ph7software/ph7builder:{$sVersion}",
            $this->readFile('installation-instructions-(start-here).txt')
        );
        $this->assertFileExists(self::projectRoot() . "/docs/RELEASE_NOTES_{$sVersion}.md");
    }

    public function testReleaseFeedIsSynchronizedWithRuntimeAndInstallerSchema(): void
    {
        $oFeed = new DOMDocument;
        $this->assertTrue($oFeed->loadXML($this->readFile('_tools/software-info.xml')));

        $oPackage = $oFeed->getElementsByTagName('ph7builder')->item(0);
        $this->assertInstanceOf(DOMElement::class, $oPackage);

        $this->assertSame('false', $this->elementValue($oPackage, 'upd-alert'));
        $this->assertSame(Version::KERNEL_VERSION_NAME, $this->elementValue($oPackage, 'name'));
        $this->assertSame(Version::KERNEL_VERSION, $this->elementValue($oPackage, 'version'));
        $this->assertSame(Version::KERNEL_BUILD, $this->elementValue($oPackage, 'build'));

        $sInstallerSchema = $this->readFile('_install/data/sql/MySQL/pH7_Core.sql');
        $this->assertSame(
            1,
            preg_match("/\('pH7Builder', 'SQL System Schema', '([^']+)', 1\)/", $sInstallerSchema, $aMatch)
        );
        $this->assertSame(
            1,
            preg_match(
                "/SQL_SCHEMA_VERSION = '([^']+)'/",
                $this->readFile('_install/controllers/InstallController.php'),
                $aInstallerMatch
            )
        );
        $this->assertSame($aMatch[1], $aInstallerMatch[1]);
        $this->assertSame($aMatch[1], $this->elementValue($oPackage, 'sql-shcema-version'));
    }

    public function testGitHubWorkflowsUsePinnedUbuntuRunner(): void
    {
        $aWorkflows = [
            'composer.yml',
            'docker.yml',
            'lock.yml',
            'phpstan.yml',
            'test.yml',
            'validate-installer.yml'
        ];

        foreach ($aWorkflows as $sWorkflow) {
            $sContents = $this->readFile('.github/workflows/' . $sWorkflow);
            $this->assertStringContainsString('ubuntu-24.04', $sContents, $sWorkflow);
            $this->assertStringNotContainsString('ubuntu-latest', $sContents, $sWorkflow);
        }
    }

    public function testComposerInstallRetriesTransientDownloadFailures(): void
    {
        foreach (['_tools/release-gate.sh', '_tools/packaging.sh', 'Dockerfile'] as $sScript) {
            $sContents = $this->readFile($sScript);

            $this->assertStringContainsString('composer_install_with_retries', $sContents, $sScript);
        }

        $sScript = <<<'BASH'
source "$1"
attempts=0
delays=()
iAttempt=99
composer() {
    ((attempts += 1))
    if ((attempts < 3)); then
        echo 'The archive download failed: HTTP/2 429 Too Many Requests' >&2
        return 1
    fi
    echo 'Dependencies installed.'
}
sleep() {
    delays+=("$1")
}
composer_install_with_retries "$2" 'Retrying dependencies' composer install
[[ "$attempts" == 3 && "${delays[*]}" == '15 30' && "$iAttempt" == 99 ]]
BASH;
        $this->assertSame(0, $this->runBash($sScript));

        $sScript = <<<'BASH'
source "$1"
attempts=0
sleep() {
    echo 'Unexpected retry.' >&2
    return 1
}
composer() {
    ((attempts += 1))
    echo 'Your requirements could not be resolved to an installable set of packages.' >&2
    echo 'The archive could not be downloaded: HTTP/2 404 Not Found.' >&2
    echo 'curl error 60: SSL certificate problem.' >&2
    return 1
}
if composer_install_with_retries "$2" 'Retrying dependencies' composer install; then
    exit 1
fi
[[ "$attempts" == 1 ]]
BASH;
        $this->assertSame(0, $this->runBash($sScript));

        $sScript = <<<'BASH'
source "$1"
attempts=0
delays=()
sleep() {
    delays+=("$1")
}
composer() {
    ((attempts += 1))
    echo 'Temporary failure in name resolution' >&2
    return 1
}
if composer_install_with_retries "$2" 'Retrying dependencies' composer install; then
    exit 1
fi
[[ "$attempts" == 3 && "${delays[*]}" == '15 30' ]]
BASH;
        $this->assertSame(0, $this->runBash($sScript));
    }

    public function testReleasePackagerDoesNotMutateOrCreateWorldWritableSourceFiles(): void
    {
        $sPackager = $this->readFile('_tools/packaging.sh');
        $sQuickStart = $this->readFile('docs/QUICK_START.md');

        $this->assertStringContainsString('git -C "$PROJECT_ROOT" archive', $sPackager);
        $this->assertStringContainsString('mktemp -d', $sPackager);
        $this->assertStringContainsString('ls-files --error-unmatch composer.lock', $sPackager);
        $this->assertStringContainsString('ls-files --error-unmatch _install/composer.lock', $sPackager);
        $this->assertStringContainsString('status --porcelain --untracked-files=all', $sPackager);
        $this->assertStringContainsString('find "$PACKAGE_DIRECTORY/_install" -type d -exec chmod 0775', $sPackager);
        $this->assertStringContainsString('chmod 0775 "$PACKAGE_DIRECTORY/_protected/app/configs"', $sPackager);
        $this->assertStringNotContainsString(
            'find "$PACKAGE_DIRECTORY/_protected/app/configs" -type',
            $sPackager
        );
        $this->assertStringContainsString('_protected/app/configs/banned', $sPackager);
        $this->assertStringContainsString('_protected/app/configs/suggestions', $sPackager);
        $this->assertStringContainsString('_protected/app/configs/routes', $sPackager);
        $this->assertStringContainsString('_protected/app/system/global/views/base/tpl/mail', $sPackager);
        $this->assertStringContainsString('_protected/app/system/modules/page/views/base', $sPackager);
        $this->assertStringContainsString('$PACKAGE_DIRECTORY/templates/themes', $sPackager);
        $this->assertGreaterThan(
            strrpos($sPackager, 'find "$sWritableDirectory" -type d -exec chmod 0775'),
            strrpos($sPackager, 'chmod 2775 "$PACKAGE_DIRECTORY/_install/data/caches"')
        );
        $this->assertStringContainsString('MUTABLE_MODULE_CONFIGS', $sPackager);
        $this->assertStringContainsString('-type f -exec chmod 0664', $sPackager);
        $this->assertStringContainsString('SHA-256 file:', $sPackager);
        $this->assertStringNotContainsString('self-update', $sPackager);
        $this->assertStringNotContainsString('chmod 666', $sPackager);
        $this->assertStringNotContainsString('chmod 777', $sPackager);
        $this->assertStringNotContainsString('sudo ', $sPackager);
        $this->assertStringNotContainsString(
            '/_protected/app/configs /var/www/ph7builder/_protected/data',
            $sQuickStart
        );
        $this->assertStringContainsString(
            'sudo chmod 0755 /var/www/ph7builder/_protected/app/configs',
            $sQuickStart
        );
        $this->assertStringContainsString(
            'Executable configuration PHP',
            $sQuickStart
        );
    }

    public function testApacheDeniesInternalPathsAndNonFrontControllerPhpFiles(): void
    {
        $sConfig = $this->readFile('.htaccess');
        $sSampleConfig = $this->readFile('sample.htaccess');

        $this->assertStringContainsString('_protected|_repository|_tests|_tools|docker', $sConfig);
        $this->assertStringContainsString('_install/(?:data|vendor)', $sConfig);
        $this->assertStringContainsString('(?!(?:index|_install/index)\\.php$)', $sConfig);
        $this->assertStringContainsString('\\.well-known/security\\.txt', $sConfig);
        $this->assertStringContainsString('^composer\\.(json|lock)$', $sConfig);
        $this->assertStringContainsString('^Dockerfile$', $sConfig);
        $this->assertSame($sConfig, $sSampleConfig);
        $this->assertStringContainsString('Require all denied', $this->readFile('_install/data/.htaccess'));
    }

    public function testDockerKeepsInstallerTokenReadableByPhpFpm(): void
    {
        $sDockerfile = $this->readFile('Dockerfile');
        $this->assertGreaterThan(
            strrpos($sDockerfile, 'chown -R www-data:www-data /var/www'),
            strrpos($sDockerfile, 'chmod 2775 /var/www/_install/data/caches')
        );
        $this->assertStringContainsString('--with-webp', $sDockerfile);
        $this->assertStringContainsString('docker/php/uploads.ini', $sDockerfile);
        $this->assertStringContainsString('upload_max_filesize = 50M', $this->readFile('docker/php/uploads.ini'));
    }

    public function testNginxConfigurationsExposeOnlyFrontControllerPhpFiles(): void
    {
        foreach (['nginx.conf', 'docker/nginx/default.conf'] as $sConfigFile) {
            $sConfig = $this->readFile($sConfigFile);

            $this->assertStringContainsString('_protected|_repository|_tests|_tools|docker', $sConfig);
            $this->assertStringContainsString('^/_install/(?:data|vendor)', $sConfig);
            $this->assertStringContainsString('location = /index.php', $sConfig);
            $this->assertStringContainsString('location = /_install/index.php', $sConfig);
            $this->assertStringContainsString('location ~ \\.php$', $sConfig);
            $this->assertSame(2, substr_count($sConfig, 'fastcgi_param HTTP_MOD_REWRITE On;'));
            $this->assertStringContainsString('^/data/.+\\.', $sConfig);
            $this->assertStringNotContainsString('|swf', $sConfig);
            $this->assertStringContainsString('composer\\.(?:json|lock)', $sConfig);
            $this->assertStringContainsString('\\.well-known/security\\.txt', $sConfig);
        }

        $sProductionConfig = $this->readFile('nginx.conf');
        $this->assertStringContainsString('listen 80 default_server;', $sProductionConfig);
        $this->assertStringContainsString('return 444;', $sProductionConfig);
        $this->assertStringNotContainsString('|swf', $this->readFile('data/.htaccess'));
    }

    private function readFile(string $sRelativePath): string
    {
        $sContents = file_get_contents(self::projectRoot() . '/' . $sRelativePath);
        $this->assertIsString($sContents);

        return $sContents;
    }

    private function elementValue(DOMElement $oParent, string $sElementName): string
    {
        $oElement = $oParent->getElementsByTagName($sElementName)->item(0);
        $this->assertInstanceOf(DOMElement::class, $oElement);

        return trim($oElement->textContent);
    }

    private static function projectRoot(): string
    {
        return dirname(PH7_PATH_PROTECTED);
    }

    private function runBash(string $sScript): int
    {
        $sLogFile = tempnam(sys_get_temp_dir(), 'ph7-composer-retry-');
        $this->assertIsString($sLogFile);

        try {
            $aDescriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w']
            ];
            $rProcess = proc_open(
                [
                    'bash',
                    '-c',
                    $sScript,
                    'bash',
                    self::projectRoot() . '/_tools/composer-install-retry.sh',
                    $sLogFile
                ],
                $aDescriptors,
                $aPipes
            );
            $this->assertIsResource($rProcess);

            fclose($aPipes[0]);
            stream_get_contents($aPipes[1]);
            stream_get_contents($aPipes[2]);
            fclose($aPipes[1]);
            fclose($aPipes[2]);

            return proc_close($rProcess);
        } finally {
            unlink($sLogFile);
        }
    }
}
