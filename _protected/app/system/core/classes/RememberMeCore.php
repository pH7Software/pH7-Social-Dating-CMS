<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2019-2021, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Core / Class
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Cookie\Cookie;
use PH7\Framework\Session\Session;
use stdClass;

class RememberMeCore
{
    public const CHECKBOX_FIELD_NAME = 'remember';
    public const STAY_LOGGED_IN_REQUESTED = 'stayed_logged_requested';
    public const DEFAULT_COOKIE_DURATION = 7776000; // 90 days

    private static int $iCookieDuration;

    public function __construct(private readonly ?string $sKeyDirectory = null)
    {
        if (!isset(self::$iCookieDuration)) {
            $this->setRememberDuration(self::DEFAULT_COOKIE_DURATION);
        }
    }

    /**
     * @param int $iDurationSeconds Duration in seconds.
     */
    public function setRememberDuration(int $iDurationSeconds): void
    {
        self::$iCookieDuration = $iDurationSeconds;
    }

    public static function getRememberDurationInDays(): int
    {
        if (!isset(self::$iCookieDuration)) {
            self::$iCookieDuration = self::DEFAULT_COOKIE_DURATION;
        }

        return (int)ceil(self::$iCookieDuration / (3600 * 24));
    }

    public function isEligible(Session $oSession): bool
    {
        return $oSession->exists(self::STAY_LOGGED_IN_REQUESTED);
    }

    public function enableSession(stdClass $oUserData): void
    {
        $sToken = $this->issueToken($oUserData);
        if ($sToken === null) {
            return;
        }

        (new Cookie)->set([
            'member_remember' => $sToken,
            'member_id' => (string)$oUserData->profileId
        ], null, self::$iCookieDuration);
    }

    public function issueToken(stdClass $oUserData): ?string
    {
        $sKey = $this->getSigningKey(true);
        if ($sKey === null) {
            return null;
        }

        $sPayload = (time() + self::$iCookieDuration) . '.' . bin2hex(random_bytes(16));

        return $sPayload . '.' . $this->sign($oUserData, $sPayload, $sKey);
    }

    public function isTokenValid(stdClass $oUserData, string $sToken): bool
    {
        if (!preg_match('/\A([0-9]{10})\.([a-f0-9]{32})\.([a-f0-9]{64})\z/', $sToken, $aParts)
            || (int)$aParts[1] <= time()) {
            return false;
        }

        $sKey = $this->getSigningKey(false);

        return $sKey !== null && hash_equals($this->sign($oUserData, $aParts[1] . '.' . $aParts[2], $sKey), $aParts[3]);
    }

    private function sign(stdClass $oUserData, string $sPayload, string $sKey): string
    {
        $sData = implode("\0", [
            'member',
            $oUserData->profileId,
            $oUserData->password,
            (int)($oUserData->isTwoFactorAuth ?? 0),
            $sPayload
        ]);

        return hash_hmac('sha256', $sData, $sKey);
    }

    // Only a successful interactive login may initialise the installation key.
    private function getSigningKey(bool $bCreate): ?string
    {
        $sPath = ($this->sKeyDirectory ?? PH7_PATH_TMP) . '.remember-me.key';
        if ($bCreate && !is_file($sPath)) {
            $rFile = @fopen($sPath, 'xb');
            if ($rFile !== false) {
                try {
                    if (!chmod($sPath, 0600) || fwrite($rFile, random_bytes(32)) !== 32) {
                        return null;
                    }
                } finally {
                    fclose($rFile);
                }
            }
        }

        $sKey = is_file($sPath) ? @file_get_contents($sPath) : false;

        return is_string($sKey) && strlen($sKey) === 32 ? $sKey : null;
    }
}
