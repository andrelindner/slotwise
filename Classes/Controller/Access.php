<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * Permissions of the backend user for the booking folder and its records.
 * Reading needs "show page" on the folder (inside a DB mount), changing records needs "edit content" as well.
 * Admins may do everything.
 */
final class Access
{
    /** The user may see the booking folder */
    public static function canSeeFolder(int $pid): bool
    {
        return self::user()->isAdmin() || self::folder($pid) !== null;
    }

    /** The user may change records in the booking folder */
    public static function canEditFolder(int $pid): bool
    {
        $user = self::user();
        if ($user->isAdmin()) {
            return true;
        }
        $page = self::folder($pid);
        return $page !== null && $user->doesUserHaveAccess($page, Permission::CONTENT_EDIT);
    }

    /** The user may see the bookings (calendar, appointment form) */
    public static function canReadBookings(int $pid): bool
    {
        return self::user()->check('tables_select', 'tx_slotwise_booking') && self::canSeeFolder($pid);
    }

    /** The user may add and change bookings */
    public static function canEditBookings(int $pid): bool
    {
        return self::canEditTable('tx_slotwise_booking', $pid);
    }

    /** The user may change records of a table in the booking folder */
    public static function canEditTable(string $table, int $pid): bool
    {
        return self::user()->check('tables_modify', $table) && self::canEditFolder($pid);
    }

    /** Page record of the folder if the user may see it, otherwise null */
    private static function folder(int $pid): ?array
    {
        if ($pid <= 0) {
            return null;
        }
        $user = self::user();
        $page = BackendUtility::readPageAccess($pid, $user->getPagePermsClause(Permission::PAGE_SHOW));
        return is_array($page) ? $page : null;
    }

    private static function user(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
