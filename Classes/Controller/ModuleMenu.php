<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use AndreLindner\Slotwise\Domain\L10n;
use TYPO3\CMS\Backend\Routing\UriBuilder;

/**
 * Tabs of the appointments module. Management tabs only for users who may modify the respective table.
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

    public function tabs(string $active): array
    {
        $tabs = [];
        foreach (self::TABS as $key => [$title, $route, $table]) {
            if ($key !== 'calendar' && !$GLOBALS['BE_USER']->check('tables_modify', $table)) {
                continue;
            }
            $tabs[] = ['title' => L10n::t($title), 'url' => (string)$this->uriBuilder->buildUriFromRoute($route), 'active' => $key === $active];
        }
        return count($tabs) > 1 ? $tabs : [];
    }
}
