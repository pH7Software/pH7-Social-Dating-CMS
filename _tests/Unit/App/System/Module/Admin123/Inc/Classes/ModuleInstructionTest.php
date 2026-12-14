<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Admin123\Inc\Classes;

require_once PH7_PATH_SYS_MOD . 'admin123/inc/class/Module.php';

use PH7\Framework\File\File;
use PH7\Module;
use PHPUnit\Framework\TestCase;

final class ModuleInstructionTest extends TestCase
{
    private string $sFixtureDirectory;
    private Module $oModule;

    protected function setUp(): void
    {
        $this->sFixtureDirectory = sys_get_temp_dir() . '/ph7-module-instructions-' . bin2hex(random_bytes(8));
        define('PH7_DOT', '.');
        define('PH7_PATH_MOD', $this->sFixtureDirectory . '/installed/');
        define('PH7_PATH_REPOSITORY', $this->sFixtureDirectory . '/repository/');

        self::assertTrue(mkdir(PH7_PATH_MOD . 'sample/install/info', 0775, true));
        self::assertTrue(mkdir(PH7_PATH_REPOSITORY . 'module/sample/install/info', 0775, true));

        $this->oModule = new Module();
        $this->oModule->setPath('sample');
    }

    protected function tearDown(): void
    {
        (new File())->remove($this->sFixtureDirectory);
    }

    public function testInstallRendersPrintedConclusionInTheResult(): void
    {
        file_put_contents(PH7_PATH_MOD . 'sample/install/info/in_conclusion.php', '<?php echo "<p>Installed.</p>";');

        $this->expectOutputString('');
        self::assertSame('<p>Installed.</p>', $this->oModule->readInstruction(Module::INSTALL));
    }

    public function testUninstallRendersPrintedConclusionInTheResult(): void
    {
        file_put_contents(PH7_PATH_REPOSITORY . 'module/sample/install/info/un_conclusion.php', '<p>Removed.</p>');

        $this->expectOutputString('');
        self::assertSame('<p>Removed.</p>', $this->oModule->readInstruction(Module::UNINSTALL));
    }

    public function testLegacyConclusionCanReturnHtml(): void
    {
        file_put_contents(PH7_PATH_MOD . 'sample/install/info/in_conclusion.php', '<?php return "<p>Next steps.</p>";');

        self::assertSame('<p>Next steps.</p>', $this->oModule->readInstruction(Module::INSTALL));
    }

    public function testMissingConclusionKeepsTheExistingError(): void
    {
        self::assertSame(
            '<p class="err_msg">' . t('Instruction file not found!') . '</p>',
            $this->oModule->readInstruction(Module::INSTALL)
        );
    }
}
