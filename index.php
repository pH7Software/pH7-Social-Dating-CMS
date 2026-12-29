<?php
/**
 * @desc           Index file for the public root.
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2011-2023, Pierre-Henry Soria. All Rights Reserved.
 * @license        See LICENSE.md and COPYRIGHT.md in the root directory.
 * @link           https://ph7builder.com
 * @package        PH7 / ROOT
 */

namespace PH7;

define('PH7', 1);

use RuntimeException;

require __DIR__ . '/WebsiteChecker.php';

$oSiteChecker = new WebsiteChecker();

try {
    $oSiteChecker->checkPhpVersion();
    $bConfigFileExists = $oSiteChecker->doesConfigFileExist();
    if ($bConfigFileExists) {
        $oSiteChecker->checkPhpExtensions();
    }
    if (!$bConfigFileExists || !$oSiteChecker->doesConfigPinCanonicalAuthority()) {
        $oSiteChecker->normalizeRequestAuthority();
    }
    if (!$bConfigFileExists) {
        if ($oSiteChecker->doesInstallFolderExist()) {
            $oSiteChecker->clearBrowserCache();
            $oSiteChecker->moveToInstaller();
        } else {
            http_response_code(500);
            echo $oSiteChecker->getNoConfigFoundMessage();
        }
        exit;
    }
} catch (RuntimeException $oExcept) {
    http_response_code(503);
    $oSiteChecker->clearBrowserCache();
    header('Content-Type: text/html; charset=utf-8');
    echo $oExcept->getMessage();
    exit;
}

if (!is_readable(__DIR__ . '/_constants.php')) {
    http_response_code(500);
    exit('Site owner: check that the web server can read _constants.php in the site root.');
}

require __DIR__ . '/_constants.php';

if (
    !defined('PH7_PATH_APP') ||
    !is_file(PH7_PATH_APP . 'Bootstrap.php') ||
    !is_readable(PH7_PATH_APP . 'Bootstrap.php')
) {
    http_response_code(500);
    echo 'pH7Builder cannot load the application.<br />';
    echo 'Site owner: check PH7_PATH_PROTECTED in _constants.php and confirm PHP can read app/Bootstrap.php there.';
    exit;
}

require PH7_PATH_APP . 'configs/constants.php';
require PH7_PATH_APP . 'includes/helpers/misc.php';
require PH7_PATH_APP . 'Bootstrap.php';

$oApp = Bootstrap::getInstance();
$oApp->setTimezoneIfNotSet();

ob_start();
$oApp->run();
ob_end_flush();
