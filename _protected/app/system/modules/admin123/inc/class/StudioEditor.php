<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Router\Uri;

final class StudioEditor
{
    public static function pages(): array
    {
        $aPages = [
            'home' => t('Homepage'), 'signup' => t('Registration'), 'login' => t('Sign in'),
            'profile' => t('Member profile'), 'browse' => t('Member search'),
        ];
        foreach (['mail' => t('Messages'), 'payment' => t('Membership plans'), 'forum' => t('Discussions')] as $sModule => $sTitle) {
            if (SysMod::isEnabled($sModule)) {
                $aPages[$sModule] = $sTitle;
            }
        }

        return $aPages;
    }

    /** Use only fictional content. Do not run member controllers or resolve real IDs from the editor. */
    public static function examples(object $oView, string $sScreen): void
    {
        if ($sScreen === 'signup') {
            require_once PH7_PATH_SYS_MOD . 'user/controllers/SignupController.php';
            $oView->progressbar_step = 1;
            $oView->progressbar_total_steps = SignupController::TOTAL_SIGNUP_STEPS + (int)$oView->is_photo_required;
            $oView->progressbar_percentage = intdiv(100, $oView->progressbar_total_steps);
        } elseif ($sScreen === 'payment') {
            require_once PH7_PATH_SYS_MOD . 'payment/inc/class/design/PaymentDesign.php';
            $oView->memberships = [
                (object)['name' => t('Example monthly plan'), 'description' => t('Join members in discussions and events.'),
                    'isPurchasable' => true, 'expirationDays' => 30, 'totalPrice' => '12.00'],
                (object)['name' => t('Example annual plan'), 'description' => t('A year of community access.'),
                    'isPurchasable' => true, 'expirationDays' => 365, 'totalPrice' => '99.00']
            ];
        } elseif ($sScreen === 'forum') {
            $oView->topics = [(object)[
                'title' => t('Sunday photo walk'), 'message' => t('Meet at the station at 10 am. All cameras welcome.'),
                'name' => 'photography', 'forumId' => 0, 'topicId' => 0
            ]];
        } elseif ($sScreen === 'mail') {
            $oView->subject = escape(t('Sunday photo walk'));
            $oView->message = escape(t('Want to join our Sunday walk?'));
            $oView->is_outbox = false;
            $oView->msg = (object)['sendDate' => date('Y-m-d H:i:s')];
        } elseif ($sScreen === 'profile') {
            $oView->first_name = 'Alex';
            $oView->country_code = 'NZ';
            $oView->punchline = escape(t('Photography, hiking and live music'));
            $oView->description = escape(t('My favourite way to explore a new city is on foot.'));
        } elseif ($sScreen === 'browse') {
            $oView->users = array_map(static fn (string $sName): object => (object)[
                'username' => $sName, 'firstName' => $sName, 'country' => 'NZ', 'city' => 'Wellington',
                'state' => 'Wellington', 'birthDate' => '1993-09-11', 'sex' => 'other', 'matchSex' => 'other'
            ], ['Alex', 'Morgan', 'Robin']);
        }
    }

    public static function choices(): array
    {
        $sDefault = DbConfig::getSetting('defaultTemplate');
        $aThemes = [];
        foreach (DesignStudioCore::THEMES as $sTheme) {
            if (is_file(PH7_PATH_TPL . $sTheme . '/config/config.ini')) {
                $aThemes[$sTheme] = ucfirst($sTheme);
            }
        }

        if (isset($aThemes[$sDefault])) {
            $aThemes = ['current' => t('Use my default theme')] + $aThemes;
        }

        return [
            'theme' => [t('Base theme'), $aThemes],
            'style' => [t('Visual style'), ['rounded' => t('Rounded'), 'soft' => t('Soft'), 'square' => t('Crisp')]],
            'mode' => [t('Appearance'), ['system' => t('Follow the device'), 'light' => t('Light'), 'dark' => t('Dark')]],
            'reading' => [t('Reading size'), [
                'theme' => t('Use the theme size'), 'relaxed' => t('Comfortable (at least 18 px)'),
                'large' => t('Large (at least 20 px)')
            ]],
            'font' => [t('Type'), ['system' => t('System sans'), 'serif' => t('Editorial serif'), 'humanist' => t('Humanist')]],
            'density' => [t('Spacing'), ['compact' => t('Compact'), 'normal' => t('Balanced'), 'airy' => t('Spacious')]],
            'contrast' => [t('Text backgrounds'), ['theme' => t('Theme surfaces'), 'solid' => t('Solid surfaces for readability')]],
            'profiles' => [t('Member photos'), ['rounded' => t('Rounded'), 'circle' => t('Circle'), 'square' => t('Square')]],
            'hero' => [t('Welcome layout'), ['classic' => t('Theme layout'), 'center' => t('Centred'), 'join' => t('Signup first')]],
            'navigation' => [t('Navigation'), ['standard' => t('Fixed at the top'), 'flow' => t('Scroll with the page')]],
            'footer' => [t('Footer links'), ['standard' => t('Theme layout'), 'columns' => t('Grouped links')]],
            'mobile' => [t('Phone controls'), ['normal' => t('Standard'), 'roomy' => t('Larger touch targets')]],
        ];
    }

    public static function input(array $aCurrent, bool $bPreview): array
    {
        $aValues = $_POST['design'] ?? null;
        if (!is_array($aValues) || array_diff_key($aValues, DesignStudioCore::DEFAULTS)
            || isset($aValues['cover']) || isset($aValues['icon'])
            || array_diff_key(DesignStudioCore::DEFAULTS, $aValues, array_flip(['cover', 'icon', 'reading', 'page', 'card', 'ink', 'link']))
        ) {
            throw new \InvalidArgumentException(t('Incomplete design. Reload the editor and try again.'));
        }
        $aDesign = DesignStudioCore::validate($aValues);
        if (!isset(self::choices()['theme'][1][$aDesign['theme']])) {
            throw new \InvalidArgumentException(t('This theme is no longer installed.'));
        }

        foreach (['icon', 'cover'] as $sKey) {
            $aDesign[$sKey] = isset($_POST['remove_' . $sKey]) ? '' : ($aCurrent[$sKey] ?? '');
            $aFile = $_FILES[$sKey] ?? [];
            if (!$bPreview && $aFile && ($aFile['error'] ?? null) !== UPLOAD_ERR_NO_FILE) {
                if (($aFile['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($aFile['tmp_name'] ?? null)
                    || !is_uploaded_file($aFile['tmp_name']) || $aFile['size'] > 2097152
                ) {
                    throw new \InvalidArgumentException(t('Upload failed. Choose a PNG or JPEG up to 2 MB.'));
                }
                $sBytes = file_get_contents($aFile['tmp_name']);
                if ($sBytes === false) {
                    throw new \InvalidArgumentException(t('This image could not be read. Choose another file.'));
                }
                $aDesign[$sKey] = DesignImageCore::store($sKey, $sBytes, PH7_PATH_PUBLIC_DATA_SYS);
            }
        }

        return $aDesign;
    }

    public static function form(array $aValues, string $sToken, string $sRevision, bool $bDraft, bool $bLive, string $sSampleToken): void
    {
        $aDefaults = DesignStudioCore::DEFAULTS;
        $sDefaults = json_encode($aDefaults, JSON_THROW_ON_ERROR);
        $aOptions = self::choices();
        if (!isset($aOptions['theme'][1][$aValues['theme']])) {
            $aValues['theme'] = '';
        }
        $bSplash = (bool)DbConfig::getSetting('splashPage');
        $bButtonOverride = DesignStudioCore::withButtons([]) !== [];
        $aPages = self::pages();
        $sGeneral = Uri::get(PH7_ADMIN_MOD, 'setting', 'general');
        $sDefaultTheme = DbConfig::getSetting('defaultTemplate');
        $sName = DbConfig::getSetting('siteName');
        $sTagline = DbConfig::getMetaMain(PH7_LANG_NAME)->slogan;
        $bHistory = DbConfig::getSetting('studioHistory', '') === 'yes';
        $bPwa = SysMod::isEnabled('pwa');
        require __DIR__ . '/../../views/base/tpl/setting/studio_form.inc.php';
    }
}
