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

    public static function choices(): array
    {
        $aThemes = in_array(DbConfig::getSetting('defaultTemplate'), DesignStudioCore::THEMES, true)
            ? ['current' => t('Use my current theme')]
            : [];
        foreach (DesignStudioCore::THEMES as $sTheme) {
            if (is_file(PH7_PATH_TPL . $sTheme . '/config/config.ini')) {
                $aThemes[$sTheme] = ucfirst($sTheme);
            }
        }

        return [
            'theme' => [t('Base theme'), $aThemes],
            'style' => [t('Visual style'), ['rounded' => t('Rounded'), 'soft' => t('Soft'), 'square' => t('Crisp')]],
            'mode' => [t('Appearance'), ['system' => t('Follow the device'), 'light' => t('Light'), 'dark' => t('Dark')]],
            'font' => [t('Type'), ['system' => t('System sans'), 'serif' => t('Editorial serif'), 'humanist' => t('Humanist')]],
            'density' => [t('Spacing'), ['compact' => t('Compact'), 'normal' => t('Balanced'), 'airy' => t('Spacious')]],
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
            || array_diff_key(DesignStudioCore::DEFAULTS, $aValues, array_flip(['cover', 'icon']))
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
            $aValues['theme'] = 'base';
        }
        $bButtonOverride = DesignStudioCore::withButtons([]) !== [];
        $aPages = self::pages();
        $sGeneral = Uri::get(PH7_ADMIN_MOD, 'setting', 'general');
        $sCurrentTheme = DbConfig::getSetting('defaultTemplate');
        $sName = DbConfig::getSetting('siteName');
        $sTagline = DbConfig::getMetaMain(PH7_LANG_NAME)->slogan;
        $bHistory = DbConfig::getSetting('studioHistory', '') === 'yes';
        $bPwa = SysMod::isEnabled('pwa');
        require __DIR__ . '/../../views/base/tpl/setting/studio_form.inc.php';
    }
}
