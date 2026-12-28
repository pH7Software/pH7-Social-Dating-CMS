<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / User
 */

namespace PH7;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Cookie\Cookie;
use PH7\Framework\Mvc\Model\Security as SecurityModel;
use PH7\Framework\Registry\Registry;
use PH7\Framework\Session\Session;

// Automatic connection ('Remember Me' feature)
if (!UserCore::auth() && Registry::getInstance()->action !== 'soon') {
    $oCookie = new Cookie;
    $sMemberId = $oCookie->get('member_id', false);
    $sToken = $oCookie->get('member_remember', false);
    if (is_string($sMemberId) && ctype_digit($sMemberId) && is_string($sToken) && $sToken !== ''
        && (int)$sMemberId > 0 && (int)$sMemberId !== PH7_GHOST_ID) {
        $oUserModel = new UserCoreModel;
        $oUser = $oUserModel->readCurrentProfile((int)$sMemberId);
        if ($oUser && (string)$oUser->profileId === $sMemberId && (new RememberMeCore)->isTokenValid($oUser, $sToken)) {
            $oMember = new UserCore;
            if ($oMember->checkAccountStatus($oUser) === true) {
                $oMember->setAuth($oUser, $oUserModel, new Session, new SecurityModel);
            }
        }
    }
    unset($oCookie, $sMemberId, $sToken);
}
