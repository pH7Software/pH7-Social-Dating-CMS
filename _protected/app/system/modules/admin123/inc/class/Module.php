<?php

/**
 * @title          Module Management
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 *
 * @version        1.2
 */

namespace PH7;

use PH7\Framework\Config\Config;
use PH7\Framework\Error\CException\PH7InvalidArgumentException;
use PH7\Framework\File as F;
use PH7\Framework\Mvc\Router\Uri;

@set_time_limit(0);
@ini_set('memory_limit', '528M');

class Module
{
    public const INSTALL = 1;
    public const UNINSTALL = 2;
    public const MIN_SQL_FILE_SIZE = 12; // Size in bytes
    public const REGEX_MODULE_FOLDER_FORMAT = '#\A[a-z0-9-]{2,35}\z#iD';

    /**
     * @internal for better compatibility with Windows, we didn't put a slash at the end of the directory constants
     */
    public const DIR = 'module';
    public const INSTALL_DIR = 'install';
    public const SQL_DIR = 'sql';
    public const INFO_DIR = 'info';

    public const INSTALL_SQL_FILE = 'install.sql';
    public const UNINSTALL_SQL_FILE = 'uninstall.sql';
    public const INSTALL_INST_CONCL_FILE = 'in_conclusion';
    public const UNINSTALL_INST_CONCL_FILE = 'un_conclusion';
    public const ROUTE_FILE = 'route.xml';

    /** @var F\File */
    private $oFile;

    /** @var string */
    private $sModsDirModFolder;

    /** @var string */
    private $sDefLangRoute;

    /** @var string */
    private $sRoutePath;

    /** @var string */
    private $sModRoutePath;

    public function __construct()
    {
        $this->oFile = new F\File();
        $this->sDefLangRoute = PH7_LANG_CODE;
        $this->sRoutePath = PH7_PATH_APP_CONFIG . 'routes/' . $this->sDefLangRoute . Uri::ROUTE_FILE_EXT;
    }

    public function setPath($sModsDirModFolder)
    {
        if (!self::isValidModuleFolder($sModsDirModFolder)) {
            throw new PH7InvalidArgumentException('Invalid module folder!');
        }

        $this->sModsDirModFolder = $sModsDirModFolder;
    }

    public function run($sSwitch)
    {
        if (empty($this->sModsDirModFolder)) {
            /*
             * $this->sModsDirModFolder attribute must be defined by the method Module::setPath() before executing the following methods!
             * See the ModuleController for more information (Module::setPath() method).
             */
            return false;
        }

        $sValue = $this->checkParam($sSwitch);

        // An uninstall executes SQL before moving the module back into the repository.
        if ($this->isDestinationOccupied($sValue, $this->sModsDirModFolder)) {
            return false;
        }

        if ($sValue === static::INSTALL) {
            $this->file($sValue);
            $this->route($sValue);
            $this->sql($sValue);
        } else {
            $this->sql($sValue);
            $this->route($sValue);
            $this->file($sValue);
        }
    }

    /**
     * Shows Available modules.
     *
     * @param string $sSwitch \PH7\Module::INSTALL | \PH7\Module::UNINSTALL
     *
     * @return array list of available modules
     */
    public function showAvailableMods($sSwitch)
    {
        $sValue = $this->checkParam($sSwitch);
        $aFolders = [];

        foreach ($this->readMods($sValue) as $sFolder) {
            $aFolders[$sFolder] = $sFolder;
        }

        return $aFolders;
    }

    /**
     * Checks if the module is valid.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     * @param string $sFolder The folder
     *
     * @return bool returns TRUE if it is correct, FALSE otherwise
     */
    public function checkModFolder($sSwitch, $sFolder)
    {
        if (!self::isValidModuleFolder($sFolder)) {
            return false;
        }

        $sValue = $this->checkParam($sSwitch);
        $sFullPath = $this->getModuleDirectory($sValue) . $sFolder;

        return is_file($sFullPath . PH7_DS . PH7_CONFIG . PH7_CONFIG_FILE)
            && $this->getModuleDirectory(static::INSTALL) !== PH7_PATH_MOD;
    }

    public function isDestinationOccupied(int $iAction, string $sFolder): bool
    {
        if (!self::isValidModuleFolder($sFolder)) {
            return true;
        }

        $iDestination = $iAction === static::INSTALL ? static::UNINSTALL : static::INSTALL;
        $sPath = $this->getModuleDirectory($iDestination) . $sFolder;

        return file_exists($sPath) || is_link($sPath);
    }

    public static function isValidModuleFolder(mixed $mFolder): bool
    {
        return is_string($mFolder) && preg_match(static::REGEX_MODULE_FOLDER_FORMAT, $mFolder) === 1;
    }

    /**
     * Get the module information in the config.ini file.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     * @param string $sFolder
     *
     * @return bool
     */
    public function readConfig($sSwitch, $sFolder)
    {
        if (!self::isValidModuleFolder($sFolder)) {
            return false;
        }

        $sValue = $this->checkParam($sSwitch);
        $sPath = $this->getModuleDirectory($sValue) . $sFolder;

        return Config::getInstance()->load($sPath . PH7_DS . PH7_CONFIG . PH7_CONFIG_FILE);
    }

    /**
     * Render the conclusion from a module's PHP template or returned HTML.
     *
     * @param int $sSwitch Module::INSTALL or Module::UNINSTALL
     */
    public function readInstruction($sSwitch): string
    {
        $sValue = $this->checkParam($sSwitch);
        $sDir = $this->sModsDirModFolder . PH7_DS . static::INSTALL_DIR . PH7_DS . static::INFO_DIR . PH7_DS;
        $sPath = ($sValue === static::INSTALL) ? PH7_PATH_MOD . $sDir . static::INSTALL_INST_CONCL_FILE : PH7_PATH_REPOSITORY . static::DIR . PH7_DS . $sDir . static::UNINSTALL_INST_CONCL_FILE;

        $sPath .= '.php';

        if (!is_file($sPath)) {
            return '';
        }

        ob_start();
        try {
            $mConclusion = require $sPath;
        } finally {
            $sOutput = ob_get_clean();
        }

        $sContent = trim($sOutput . (is_string($mConclusion) ? $mConclusion : ''));

        return in_array($sContent, ['0', '1'], true) ? '' : $sContent;
    }

    private function getModuleDirectory(int $iAction): string
    {
        return $iAction === static::INSTALL ? PH7_PATH_REPOSITORY . static::DIR . PH7_DS : PH7_PATH_MOD;
    }

    /**
     * Read the modules folders.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     *
     * @return array returns the module folders
     */
    private function readMods($sSwitch)
    {
        return $this->oFile->readDirs($this->getModuleDirectory($sSwitch));
    }

    /**
     * FOR INSTALL: Movement of the back module of the repository to the modules directory OR FOR UNINSTALL: Movement of the back module of the modules directory to the repository.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     *
     * @return void
     */
    private function file($sSwitch)
    {
        if ($sSwitch === static::INSTALL) {
            $this->oFile->systemRename(PH7_PATH_REPOSITORY . static::DIR . PH7_DS . $this->sModsDirModFolder, PH7_PATH_MOD); // Files of module
            $this->oFile->chmod(PH7_PATH_MOD . $this->sModsDirModFolder, 0775);
        } else {
            $this->oFile->systemRename(PH7_PATH_MOD . $this->sModsDirModFolder, PH7_PATH_REPOSITORY . static::DIR . PH7_DS); // Files of module
            $this->oFile->chmod(PH7_PATH_REPOSITORY . static::DIR . PH7_DS . $this->sModsDirModFolder, 0775);
        }
    }

    /**
     * FOR INSTALL: Execute SQL statements for module installation OR FOR UNINSTALL: Uninstalling the database.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     *
     * @return void if it found a query SQL error, it display an error message with exit() function
     */
    private function sql($sSwitch)
    {
        $sSqlFile = Config::getInstance()->values['database']['type_name'] . PH7_DS . ($sSwitch === static::INSTALL ? static::INSTALL_SQL_FILE : static::UNINSTALL_SQL_FILE);
        $sPath = PH7_PATH_MOD . $this->sModsDirModFolder . PH7_DS . static::INSTALL_DIR . PH7_DS . static::SQL_DIR . PH7_DS . $sSqlFile;

        if (is_file($sPath) && filesize($sPath) > static::MIN_SQL_FILE_SIZE) {
            $mQuery = (new ModuleModel())->run($sPath);

            if ($mQuery !== true) {
                exit(t('Unable to execute the query SQL of module.<br />Error Message: %0%', '<pre>' . print_r($mQuery) . '</pre>'));
            }
        }
    }

    /**
     * Add or remove the routes module.
     *
     * @param string $sSwitch module::INSTALL or Module::UNINSTALL constant
     *
     * @return void
     */
    private function route($sSwitch)
    {
        $this->sModRoutePath = PH7_PATH_MOD . $this->sModsDirModFolder . PH7_DS . static::INSTALL_DIR . PH7_DS . static::ROUTE_FILE;

        if (is_file($this->sModRoutePath)) {
            ($sSwitch === static::INSTALL) ? $this->addRoute() : $this->removeRoute();

            // Refresh the route file XML to take into account the new URL rules
            Uri::clearCache('routefile');
        }
    }

    /**
     * Add the module routes in the global configs/routes/<lang>.xml file.
     *
     * @return bool
     */
    private function addRoute()
    {
        $sRoute = $this->oFile->getFile($this->sRoutePath);
        $sModRoute = $this->oFile->getFile($this->sModRoutePath);

        $sNewRoute = str_replace('</routes>', '', $sRoute);
        $sNewRoute .= $sModRoute . F\File::EOL . '</routes>';

        return $this->oFile->putFile($this->sRoutePath, $sNewRoute);
    }

    /**
     * Remove the module routes in the global configs/routes/<lang>.xml file.
     *
     * @return bool
     */
    private function removeRoute()
    {
        $sRoute = $this->oFile->getFile($this->sRoutePath);
        $sModRoute = $this->oFile->getFile($this->sModRoutePath);

        $sNewRoute = str_replace($sModRoute . F\File::EOL, '', $sRoute);

        return $this->oFile->putFile($this->sRoutePath, $sNewRoute);
    }

    /**
     * Remove the module repository folder.
     *
     * @param string $sModuleDir folder of module
     *
     * @return bool returns TRUE if the folder has been deleted, FALSE otherwise
     */
    private function removeModDir($sModuleDir)
    {
        if (!self::isValidModuleFolder($sModuleDir)) {
            return false;
        }

        return $this->oFile->deleteDir(PH7_PATH_REPOSITORY . static::DIR . PH7_DS . $sModuleDir);
    }

    /**
     * Checks if the constant is correct.
     *
     * Note: This method is valid only for public methods, it is not necessary to check the private methods.
     *
     * @param string $sSwitch the check constant
     *
     * @return string returns the constant if it is correct, otherwise an error message with exit() function
     */
    private function checkParam($sSwitch)
    {
        if ($sSwitch === static::INSTALL) {
            return static::INSTALL;
        }

        if ($sSwitch === static::UNINSTALL) {
            return static::UNINSTALL;
        }

        $sMsg = sprintf(
            'Wrong value in the parameter of the method: %s in the class: %s',
            __METHOD__,
            __CLASS__
        );
        exit($sMsg);
    }
}
