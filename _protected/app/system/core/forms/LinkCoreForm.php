<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Core / Form
 */

namespace PH7;

defined('PH7') or exit('Restricted access');

use PFBC\Element\Hidden;
use PFBC\Element\Password;
use PFBC\Element\Submit;
use PFBC\Element\Token;
use PH7\Framework\Mvc\Request\Http;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Security\CSRF\Token as SecurityToken;

class LinkCoreForm
{
    /**
     * @param string $sLabel Link name of submit form
     * @param string $sModule
     * @param string $sController
     * @param string $sAction
     * @param array $aParams The parameters
     *
     * @param bool $bConfirmPassword Ask for the current password before sensitive actions.
     *
     * @return void
     *
     * @throws Framework\File\IOException
     */
    public static function display($sLabel, $sModule, $sController, $sAction, array $aParams, bool $bConfirmPassword = false)
    {
        $sUrl = self::getFormUrl($sModule, $sController, $sAction);

        $oForm = new \PFBC\Form('form_link');
        $oForm->configure(['action' => $sUrl, 'class' => 'form_link']);
        $oForm->addElement(new Hidden('submit_link', 'form_link'));
        $oForm->addElement(new Token(SecurityToken::getNameFromUrl($sUrl)));

        foreach ($aParams as $sKey => $sVal) {
            $oForm->addElement(new Hidden($sKey, $sVal));
        }

        if ($bConfirmPassword) {
            $oForm->addElement(new Password(t('Current password:'), 'current_password', [
                'required' => 1,
                'autocomplete' => 'current-password'
            ]));
        }

        $oForm->addElement(new Submit($sLabel, ['class' => 'form_link']));
        $oForm->render();
    }

    /**
     * @param string $sModule
     * @param string $sController
     * @param string $sAction
     *
     * @return string
     *
     * @throws Framework\File\IOException
     */
    private static function getFormUrl($sModule, $sController, $sAction)
    {
        if (!isset($sModule, $sController, $sAction)) {
            return (new Http)->currentUrl();
        }

        return Uri::get($sModule, $sController, $sAction);
    }
}
