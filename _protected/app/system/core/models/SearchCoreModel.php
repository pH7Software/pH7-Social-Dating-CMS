<?php

/**
 * @title          Search Core Model Class
 *
 * @desc           Useful methods for the Search.
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 *
 * @version        1.3
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

class SearchCoreModel
{
    public const ASC = 1;
    public const DESC = 2;

    public const NAME = 'name';
    public const TITLE = 'title';
    public const VIEWS = 'views';
    public const RATING = 'votes';
    public const DOWNLOADS = 'downloads';
    public const LATEST = 'joinDate';
    public const LAST_ACTIVITY = 'lastActivity';
    public const LAST_EDIT = 'lastEdit';
    public const LAST_VISIT = 'lastVisit';
    public const PENDING_APPROVAL = 'active';
    public const EMAIL = 'email';
    public const USERNAME = 'username';
    public const FIRST_NAME = 'firstName';
    public const LAST_NAME = 'lastName';
    public const CREATED = 'createdDate';
    public const SEND_DATE = 'sendDate';
    public const ADDED_DATE = 'addedDate';
    public const UPDATED = 'updatedDate';
    public const FEATURED = 'featured';
    public const IP = 'ip';

    /**
     * Private constructor to prevent instantiation of class since it's a static class.
     */
    private function __construct()
    {
    }

    /**
     * Order By method.
     *
     * @param string      $sColumn  Table Column
     * @param int         $iSort    SearchCoreModel::ASC OR SearchCoreModel::DESC
     * @param string|null $sAsTable The Alias Table, this prevents the ambiguous clause
     *
     * @return string SQL order by query
     */
    public static function order($sColumn, $iSort = self::ASC, $sAsTable = null)
    {
        $iSort = (int)$iSort; // Make sure it's an integer and not a digit string!

        switch ($sColumn) {
            case static::NAME:
            case static::TITLE:
            case static::VIEWS:
            case static::RATING:
            case static::DOWNLOADS:
            case static::LATEST:
            case static::LAST_ACTIVITY:
            case static::LAST_EDIT:
            case static::LAST_VISIT:
            case static::PENDING_APPROVAL:
            case static::EMAIL:
            case static::USERNAME:
            case static::FIRST_NAME:
            case static::LAST_NAME:
            case static::CREATED:
            case static::SEND_DATE:
            case static::ADDED_DATE:
            case static::UPDATED:
            case static::FEATURED:
                $sAsTable = !empty($sAsTable) ? $sAsTable . '.' : '';
                $sOrderBy = $sColumn;
                break;
            default:
                $sAsTable = ''; // No Alias because it is an SQL function
                $sOrderBy = Db::RAND; // Default value is RAND()
        }

        return ' ORDER BY ' . $sAsTable . $sOrderBy . static::sort($iSort);
    }

    public static function escapeLikeWildcards(string $sValue): string
    {
        return strtr($sValue, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }

    /**
     * @param int $iSort
     *
     * @return string
     */
    private static function sort($iSort)
    {
        return $iSort === static::DESC ? ' DESC ' : ' ASC ';
    }
}
