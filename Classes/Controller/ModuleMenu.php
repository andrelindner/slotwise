<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use AndreLindner\Slotwise\Domain\L10n;
use TYPO3\CMS\Backend\Routing\UriBuilder;

/**
 * Tabs of the appointments module. The calendar only for users who may see the bookings,
 * management tabs only for users who may modify the respective table in the booking folder.
 */
final class ModuleMenu
{
    private const TABS = [
        'calendar' => ['be.tab.calendar', 'slotwise', 'tx_slotwise_booking'],
        'services' => ['be.tab.services', 'slotwise.services', 'tx_slotwise_service'],
        'team' => ['be.tab.team', 'slotwise.team', 'tx_slotwise_resource'],
        'absences' => ['be.tab.absences', 'slotwise.absences', 'tx_slotwise_closure'],
        'mails' => ['be.tab.mails', 'slotwise.mails', 'tx_slotwise_mailtext'],
        'settings' => ['be.tab.settings', 'slotwise.settings', 'tx_slotwise_service'],
    ];

    public function __construct(private readonly UriBuilder $uriBuilder) {}

    public function tabs(string $active, int $pid): array
    {
        $tabs = [];
        foreach (self::TABS as $key => [$title, $route, $table]) {
            if (!self::allowed($key, $table, $pid)) {
                continue;
            }
            $tabs[] = ['title' => L10n::t($title), 'url' => (string)$this->uriBuilder->buildUriFromRoute($route), 'active' => $key === $active];
        }
        return count($tabs) > 1 ? $tabs : [];
    }

    /** URL of the first management tab the user may open, or null */
    public function firstAllowedUrl(int $pid): ?string
    {
        foreach (self::TABS as $key => [, $route, $table]) {
            if ($key !== 'calendar' && self::allowed($key, $table, $pid)) {
                return (string)$this->uriBuilder->buildUriFromRoute($route);
            }
        }
        return null;
    }

    private static function allowed(string $key, string $table, int $pid): bool
    {
        return $key === 'calendar' ? Access::canReadBookings($pid) : Access::canEditTable($table, $pid);
    }
}
