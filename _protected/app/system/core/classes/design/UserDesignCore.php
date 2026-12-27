<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Core / Class / Design
 */

namespace PH7;

use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Mvc\Model\DbConfig;

class UserDesignCore extends Design
{
    const NONE_IMG_FILENAME = 'none.svg';
    const PENDING_IMG_FILENAME = 'pending.svg';

    public static function loginButtonLabel(string $sDefault): string
    {
        return DbConfig::getLanguageSetting('loginButtonLabel') ?: $sDefault;
    }

    public static function signupButtonLabel(): string
    {
        return DbConfig::getLanguageSetting('signupButtonLabel') ?: t('Join for free!');
    }

    /**
     * Ajax counter endpoint to count the number of users registered on the site.
     *
     * @return void
     */
    public function userCounter()
    {
        $this->staticFiles('js', PH7_STATIC . PH7_JS, 'jquery/counter.js,Stat.js');
        echo '<div class="stat_total_users"></div>';
    }
}
