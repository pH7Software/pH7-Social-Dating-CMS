<?php

declare(strict_types=1);

namespace PH7\Test\Unit\Tools\Cli\Module;

use PH7\Cli\Module\ModulePackage;
use PHPUnit\Framework\TestCase;

final class ModulePackageTest extends TestCase
{
    private const CONFIG = "[module]\ndefault_controller=main\n[module.information]\nname=Test\nversion=1.0.0\n";
    private string $sRoot;

    protected function setUp(): void
    {
        $this->sRoot = sys_get_temp_dir() . '/ph7-module-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->sRoot . '/_repository/module', 0775, true));
        self::assertTrue(mkdir($this->sRoot . '/_protected/app/modules', 0775, true));
    }

    protected function tearDown(): void
    {
        $oFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($oFiles as $oFile) {
            $oFile->isDir() ? rmdir($oFile->getPathname()) : unlink($oFile->getPathname());
        }
        rmdir($this->sRoot);
    }

    public function testValidPackageIsStagedWithoutExecutingFiles(): void
    {
        $sZip = $this->archive(['test-module/config/config.ini' => self::CONFIG, 'test-module/controller.php' => '<?php throw new RuntimeException;']);
        self::assertSame('test-module', (new ModulePackage($this->sRoot))->stage($sZip, hash_file('sha256', $sZip)));
        self::assertSame('<?php throw new RuntimeException;', file_get_contents($this->sRoot . '/_repository/module/test-module/controller.php'));
        self::assertSame([], glob($this->sRoot . '/_repository/.module-stage-*'));
    }

    public function testIncorrectChecksumIsRejectedBeforeStaging(): void
    {
        $sZip = $this->archive(['test-module/config/config.ini' => self::CONFIG]);
        $this->reject($sZip, str_repeat('0', 64));
    }

    public function testTraversalExtraModuleAndMissingConfigAreRejected(): void
    {
        foreach ([
            ['test-module/../outside.php' => 'outside'],
            ['test-module/config/config.ini' => self::CONFIG, 'other-module/config/config.ini' => self::CONFIG],
            ['test-module/README.md' => 'missing config'],
            ['test-module/config/config.ini' => self::CONFIG, 'test-module/config/CONFIG.ini' => 'duplicate'],
            ['test-module/config/config.ini' => self::CONFIG, 'test-module/danger\\outside.php' => 'outside']
        ] as $aFiles) {
            $sZip = $this->archive($aFiles);
            $this->reject($sZip, hash_file('sha256', $sZip));
        }
        self::assertFileDoesNotExist($this->sRoot . '/_repository/module/outside.php');
    }

    public function testSymlinksAreRejected(): void
    {
        $sZip = $this->archive(['test-module/config/config.ini' => self::CONFIG, 'test-module/link' => '/']);
        $oZip = new \ZipArchive();
        self::assertTrue($oZip->open($sZip));
        self::assertTrue($oZip->setExternalAttributesName('test-module/link', \ZipArchive::OPSYS_UNIX, 0120777 << 16));
        $oZip->close();
        $this->reject($sZip, hash_file('sha256', $sZip));
    }

    public function testExistingInstalledOrStagedModuleIsPreserved(): void
    {
        $sZip = $this->archive(['test-module/config/config.ini' => self::CONFIG]);
        $sInstalled = $this->sRoot . '/_protected/app/modules/test-module';
        mkdir($sInstalled);
        file_put_contents($sInstalled . '/custom.php', 'keep');
        $this->reject($sZip, hash_file('sha256', $sZip));
        self::assertSame('keep', file_get_contents($sInstalled . '/custom.php'));
        $sStaged = $this->sRoot . '/_repository/module/another-module';
        mkdir($sStaged);
        file_put_contents($sStaged . '/custom.php', 'staged');
        $sSecondZip = $this->archive(['another-module/config/config.ini' => self::CONFIG]);
        try {
            (new ModulePackage($this->sRoot))->stage($sSecondZip, hash_file('sha256', $sSecondZip));
            self::fail('Existing staged module was overwritten.');
        } catch (\RuntimeException) {
            self::assertSame('staged', file_get_contents($sStaged . '/custom.php'));
        }
    }

    public function testInvalidConfigIsRejectedAfterExtractionAndCleansUp(): void
    {
        $sZip = $this->archive(['test-module/config/config.ini' => 'invalid']);
        $this->reject($sZip, hash_file('sha256', $sZip));
    }

    public function testPartialExtractionCleansUpOnFileDirectoryCollision(): void
    {
        $sZip = $this->archive([
            'test-module/config/config.ini' => self::CONFIG,
            'test-module/file' => 'content',
            'test-module/file/child' => 'collision'
        ]);
        // Reject the conflicting directory before creating any files.
        $this->reject($sZip, hash_file('sha256', $sZip));
    }

    private function archive(array $aFiles): string
    {
        $sZip = $this->sRoot . '/package-' . bin2hex(random_bytes(4)) . '.zip';
        $oZip = new \ZipArchive();
        self::assertTrue($oZip->open($sZip, \ZipArchive::CREATE));
        foreach ($aFiles as $sName => $sContent) {
            self::assertTrue($oZip->addFromString($sName, $sContent));
        }
        self::assertTrue($oZip->close());

        return $sZip;
    }

    private function reject(string $sZip, string $sChecksum): void
    {
        try {
            (new ModulePackage($this->sRoot))->stage($sZip, $sChecksum);
            self::fail('Invalid package was accepted.');
        } catch (\RuntimeException) {
            self::assertSame([], glob($this->sRoot . '/_repository/module/*'));
            self::assertSame([], glob($this->sRoot . '/_repository/.module-stage-*'));
        }
    }
}
