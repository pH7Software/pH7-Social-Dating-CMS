<?php

/**
 * @author           pH7Builder contributors
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Model\Engine\Db;

/** Keep optional design values within the existing 150-character settings column on older sites too. */
final class DesignStoreCore
{
    public static function read(string $sSlot): array
    {
        if (!in_array($sSlot, ['live', 'draft', 'previous'], true)) {
            throw new \InvalidArgumentException('Unknown design snapshot.');
        }
        $rStatement = Db::getInstance()->prepare(
            'SELECT settingName, settingValue FROM' . Db::prefix(DbTableName::SETTING) .
            'WHERE settingName LIKE :prefix'
        );
        $sPrefix = 'studio.' . $sSlot . '.';
        $rStatement->execute(['prefix' => $sPrefix . '%']);
        $aValues = [];
        foreach ($rStatement->fetchAll(\PDO::FETCH_KEY_PAIR) as $sName => $sValue) {
            $aValues[substr($sName, strlen($sPrefix))] = $sValue;
        }

        if (empty($aValues) || ($aValues['enabled'] ?? '') !== 'yes') {
            return [];
        }
        unset($aValues['enabled']);
        try {
            return DesignStudioCore::validate($aValues);
        } catch (\InvalidArgumentException) {
            return [];
        }
    }

    /** The revision is the version the editor loaded, including any other admin's draft. */
    public static function revision(): string
    {
        return (string)DbConfig::getSetting('studioRevision', 'initial');
    }

    public static function save(string $sAction, array $aDesign, string $sRevision): void
    {
        if ($sAction === 'restore' && DbConfig::getSetting('studioHistory', '') !== 'yes') {
            throw new \InvalidArgumentException(t('No previous design is available yet.'));
        }

        $oDb = Db::getInstance();
        $oDb->beginTransaction();
        try {
            DbConfig::setOptionalSetting('studioLock', '1', 'design');
            $rRevision = $oDb->prepare(
                'SELECT settingValue FROM' . Db::prefix(DbTableName::SETTING) . "WHERE settingName = 'studioRevision' FOR UPDATE"
            );
            $rRevision->execute();
            if (($rRevision->fetchColumn() ?: 'initial') !== $sRevision) {
                throw new \RuntimeException(t('Another administrator saved a design. Reload before editing again.'));
            }
            $rRevision->closeCursor();

            if ($sAction === 'draft') {
                self::write('draft', DesignStudioCore::validate($aDesign));
            } else {
                $aNext = match ($sAction) {
                    'publish' => DesignStudioCore::validate($aDesign),
                    'reset' => [],
                    'restore' => self::read('previous'),
                    default => throw new \InvalidArgumentException('Invalid design action.')
                };
                $aCurrent = self::read('live');
                if ($aCurrent !== $aNext) {
                    self::write('previous', $aCurrent);
                    DbConfig::setOptionalSetting('studioHistory', 'yes', 'design');
                    self::write('live', $aNext);
                }
                self::write('draft', []);
            }
            DbConfig::setOptionalSetting('studioRevision', bin2hex(random_bytes(12)), 'design');
            $oDb->commit();
        } catch (\Throwable $oError) {
            if ($oDb->inTransaction()) {
                $oDb->rollBack();
            }

            throw $oError;
        }

        DbConfig::clearCache();
        DesignStudioCore::refresh();
    }

    private static function write(string $sSlot, array $aDesign): void
    {
        $rDelete = Db::getInstance()->prepare(
            'DELETE FROM' . Db::prefix(DbTableName::SETTING) . 'WHERE settingName LIKE :prefix'
        );
        $sPrefix = 'studio.' . $sSlot . '.';
        $rDelete->execute(['prefix' => $sPrefix . '%']);
        if ($aDesign) {
            foreach (['enabled' => 'yes'] + $aDesign as $sKey => $sValue) {
                DbConfig::setOptionalSetting($sPrefix . $sKey, $sValue, 'design');
            }
        }
    }
}
