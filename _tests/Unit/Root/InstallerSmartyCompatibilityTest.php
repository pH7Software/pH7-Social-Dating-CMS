<?php

/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PHPUnit\Framework\TestCase;
use Smarty\Smarty;

require_once dirname(PH7_PATH_PROTECTED) . '/_install/vendor/autoload.php';

final class InstallerSmartyCompatibilityTest extends TestCase
{
    public function testEveryInstallerTemplateCompilesWithLockedSmarty(): void
    {
        $sTemplateDirectory = dirname(PH7_PATH_PROTECTED) . '/_install/views/base';
        $sCompileDirectory = sys_get_temp_dir() . '/ph7-smarty-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($sCompileDirectory, 0700));

        try {
            $oSmarty = $this->createSmarty($sTemplateDirectory, $sCompileDirectory);
            $iTemplateCount = 0;

            $oTemplates = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sTemplateDirectory, \FilesystemIterator::SKIP_DOTS)
            );

            /** @var \SplFileInfo $oTemplate */
            foreach ($oTemplates as $oTemplate) {
                if (!$oTemplate->isFile() || $oTemplate->getExtension() !== 'tpl') {
                    continue;
                }

                $sRelativePath = substr($oTemplate->getPathname(), strlen($sTemplateDirectory) + 1);
                $oSmarty->createTemplate($sRelativePath)->compileTemplateSource();
                ++$iTemplateCount;
            }

            self::assertGreaterThan(0, $iTemplateCount);
        } finally {
            $this->removeDirectory($sCompileDirectory);
        }
    }

    public function testDatabaseFormUsesTheSelectedSetupAndFinishesAtFullProgress(): void
    {
        $sInstaller = dirname(PH7_PATH_PROTECTED) . '/_install/';
        require_once $sInstaller . 'library/Controllable.class.php';
        require_once $sInstaller . 'library/Controller.class.php';
        define('PH7_URL_INSTALL', PH7_URL_ROOT . '_install/');
        define('PH7_URL_SLUG_INSTALL', PH7_URL_INSTALL . '?a=');
        define('PH7_REQUIRED_SQL_VERSION', '8.0.0');
        require $sInstaller . 'langs/en/install.lang.php';

        $sCompileDirectory = sys_get_temp_dir() . '/ph7-smarty-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($sCompileDirectory, 0700));

        try {
            $oSmarty = $this->createSmarty($sInstaller . 'views/base', $sCompileDirectory);
            $oSmarty->assign([
                'LANG' => $LANG, 'software_name' => 'pH7Builder', 'software_version' => '91.8.7 - Build 42',
                'software_major_version' => '91',
                'software_author' => '', 'software_copyright' => '', 'software_website' => \PH7\Controller::SOFTWARE_WEBSITE,
                'tpl_name' => 'base', 'current_year' => '2026', 'action_token' => 'csrf-test',
                'sept_number' => 4, 'total_install_steps' => 7
            ]);
            $_SESSION['val'] = ['ffmpeg_path' => '', 'bug_report_email' => 'test@example.test'];
            $_SESSION['db'] = [
                'hostname' => 'db.test', 'username' => 'app', 'password' => 'private-value',
                'name' => 'demo', 'prefix' => 'ph7_', 'charset' => 'utf8mb4', 'port' => '3306'
            ];

            $oSmarty->assign('compose_database', '');
            $sManual = $oSmarty->fetch('config_system.tpl');
            self::assertSame(1, substr_count($sManual, '<meta name="generator" content="pH7Builder 91 (https://ph7builder.com/)"'));
            self::assertStringContainsString('name="db_password"', $sManual);
            self::assertStringContainsString('value="db.test"', $sManual);
            self::assertStringNotContainsString('private-value', $sManual);

            $oSmarty->assign('compose_database', 'demo');
            $sLocal = $oSmarty->fetch('config_system.tpl');
            self::assertStringNotContainsString('name="db_', $sLocal);
            self::assertStringNotContainsString('private-value', $sLocal);
            self::assertStringContainsString('name="bug_report_email"', $sLocal);
            self::assertStringContainsString('value="csrf-test"', $sLocal);

            $oSmarty->assign('sept_number', 7);
            $oDocument = new \DOMDocument();
            $oDocument->loadHTML($oSmarty->fetch('finish.tpl'), LIBXML_NOERROR);
            $oProgress = $oDocument->getElementsByTagName('progress')->item(0);
            self::assertInstanceOf(\DOMElement::class, $oProgress);
            self::assertSame('7', $oProgress->getAttribute('max'));
            self::assertSame('7', $oProgress->getAttribute('value'));
        } finally {
            $this->removeDirectory($sCompileDirectory);
        }
    }

    private function createSmarty(string $sTemplateDirectory, string $sCompileDirectory): Smarty
    {
        $oSmarty = new Smarty();
        $oSmarty->setUseSubDirs(true);
        $oSmarty->setTemplateDir($sTemplateDirectory);
        $oSmarty->setCompileDir($sCompileDirectory);

        return $oSmarty;
    }

    private function removeDirectory(string $sDirectory): void
    {
        if (!is_dir($sDirectory)) {
            return;
        }

        $oFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var \SplFileInfo $oFile */
        foreach ($oFiles as $oFile) {
            if ($oFile->isDir()) {
                rmdir($oFile->getPathname());
            } else {
                unlink($oFile->getPathname());
            }
        }

        rmdir($sDirectory);
    }
}
