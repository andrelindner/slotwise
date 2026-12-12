<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use TYPO3\CMS\Backend\Routing\UriBuilder;

/**
 * Reiter des Moduls „Termine“. Verwaltungsreiter nur für Benutzer, die die jeweilige Tabelle bearbeiten dürfen.
 */
final class ModuleMenu
{
    private const TABS = [
        'calendar' => ['Kalender', 'slotwise', 'tx_slotwise_booking'],
        'services' => ['Leistungen', 'slotwise.services', 'tx_slotwise_service'],
        'team' => ['Team & Räume', 'slotwise.team', 'tx_slotwise_resource'],
        'absences' => ['Urlaub & Schließtage', 'slotwise.absences', 'tx_slotwise_closure'],
        'mails' => ['E-Mails', 'slotwise.mails', 'tx_slotwise_mailtext'],
        'settings' => ['Einstellungen', 'slotwise.settings', 'tx_slotwise_service'],
    ];

    public function __construct(private readonly UriBuilder $uriBuilder) {}

    public function tabs(string $active): array
    {
        $tabs = [];
        foreach (self::TABS as $key => [$title, $route, $table]) {
            if ($key !== 'calendar' && !$GLOBALS['BE_USER']->check('tables_modify', $table)) {
                continue;
            }
            $tabs[] = ['title' => $title, 'url' => (string)$this->uriBuilder->buildUriFromRoute($route), 'active' => $key === $active];
        }
        return count($tabs) > 1 ? $tabs : [];
    }
}
