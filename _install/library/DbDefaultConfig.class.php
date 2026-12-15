<?php
/**
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2018-2020, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Install / Library
 */

namespace PH7;

defined('PH7') or exit('Restricted access');

final class DbDefaultConfig
{
    public const HOSTNAME = 'localhost';
    public const USERNAME = 'root';
    public const NAME = 'ph7builder';
    public const PREFIX = 'ph7_';
    public const PORT = '3306';
    public const CHARSET = 'utf8mb4';

    /**
     * Only the bundled Compose stack opts in. Never infer this from the request host.
     */
    public static function composeDatabase(): array
    {
        if (getenv('PH7_INSTALL_COMPOSE') !== '1') {
            return [];
        }

        $aSettings = [
            'db_hostname' => 'db',
            'db_username' => getenv('MYSQL_USER'),
            'db_password' => getenv('MYSQL_PASSWORD'),
            'db_name' => getenv('MYSQL_DATABASE'),
            'db_port' => self::PORT,
            'db_prefix' => self::PREFIX
        ];

        return in_array(false, $aSettings, true) || in_array('', $aSettings, true) ? [] : $aSettings;
    }
}
