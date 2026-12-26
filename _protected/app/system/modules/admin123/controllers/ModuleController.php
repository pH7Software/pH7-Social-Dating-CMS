<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\File\File;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Layout\Html\Security as HtmlSecurity;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\CSRF\Token;
use PH7\Framework\Url\Header;

class ModuleController extends Controller
{
    /** @var Module */
    private $oModule;

    /** @var string */
    private $sModsDirModFolder;

    /** @var string */
    private $sTitle;

    public function __construct()
    {
        parent::__construct();

        $this->oModule = new Module();

        $this->view->oFile = new File();
        $this->view->oModule = $this->oModule;
        $this->view->designSecurity = new HtmlSecurity(); // Renders the install/uninstall forms' action token
    }

    public function disable()
    {
        $this->sTitle = t('Enable/Disable System Modules');
        $this->view->page_title = $this->sTitle;
        $this->view->h1_title = $this->sTitle;

        $this->output();
    }

    public function index()
    {
        if ($this->httpRequest->postExists('submit_mod_install')) {
            $this->requireModuleActionToken();

            if ($this->oModule->checkModFolder(Module::INSTALL, $this->httpRequest->post('submit_mod_install'))) {
                $this->sModsDirModFolder = $this->httpRequest->post('submit_mod_install'); // Module Directory Path
                $this->finishModuleAction(Module::INSTALL, t('Module installed'), 'install.tpl');
            }
        } elseif ($this->httpRequest->postExists('submit_mod_uninstall')) {
            $this->requireModuleActionToken();

            if ($this->oModule->checkModFolder(Module::UNINSTALL, $this->httpRequest->post('submit_mod_uninstall'))) {
                $this->sModsDirModFolder = $this->httpRequest->post('submit_mod_uninstall'); // Module Directory Path
                $this->finishModuleAction(Module::UNINSTALL, t('Module uninstalled'), 'uninstall.tpl');
            }
        } else {
            $this->sTitle = t('Module Manager');
            $this->view->page_title = $this->sTitle;
            $this->view->h1_title = $this->sTitle;

            $this->output();
        }
    }

    private function requireModuleActionToken(): void
    {
        if ((new Token())->check('module_action')) {
            return;
        }

        Header::redirect(
            Uri::get(PH7_ADMIN_MOD, 'module', 'index'),
            Form::errorTokenMsg(),
            Design::ERROR_TYPE
        );
    }

    private function finishModuleAction(int $iAction, string $sTitle, string $sTemplate): void
    {
        $this->oModule->setPath($this->sModsDirModFolder);

        if ($this->oModule->run($iAction) === false) {
            Header::redirect(
                Uri::get(PH7_ADMIN_MOD, 'module', 'index'),
                t('Another copy is already in place. Review the two module folders before continuing.'),
                Design::ERROR_TYPE
            );

            return;
        }

        $iDestination = $iAction === Module::INSTALL ? Module::UNINSTALL : Module::INSTALL;
        if (!$this->oModule->checkModFolder($iDestination, $this->sModsDirModFolder)
            || $this->oModule->checkModFolder($iAction, $this->sModsDirModFolder)
        ) {
            Header::redirect(
                Uri::get(PH7_ADMIN_MOD, 'module', 'index'),
                t('The module operation could not be confirmed. Check the module files before trying again.'),
                Design::ERROR_TYPE
            );
        }

        $this->view->page_title = $sTitle;
        $this->view->h1_title = $sTitle;
        $this->view->content = $this->oModule->readInstruction($iAction);
        $this->manualTplInclude($sTemplate);

        $this->output();
    }
}
