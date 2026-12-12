<?php

use AndreLindner\Slotwise\Controller\CalendarController;
use AndreLindner\Slotwise\Controller\ManageController;

/**
 * Backend-Modul „Termine“: Kalender mit allen Buchungen, Termine eintragen und bearbeiten.
 */
return [
    'slotwise' => [
        'position' => ['after' => 'dashboard'],
        'standalone' => true,
        'access' => 'user',
        'workspaces' => 'live',
        'path' => '/module/slotwise',
        'iconIdentifier' => 'slotwise-module',
        'labels' => [
            'title' => 'Termine',
            'description' => 'Terminkalender sowie Leistungen, Team und Räume, Urlaub und Schließtage.',
            'shortDescription' => 'Terminkalender',
        ],
        'routes' => [
            '_default' => ['target' => CalendarController::class . '::indexAction'],
            'edit' => ['target' => CalendarController::class . '::editAction'],
            'save' => ['target' => CalendarController::class . '::saveAction', 'methods' => ['POST']],
            'status' => ['target' => CalendarController::class . '::statusAction', 'methods' => ['POST']],
            'services' => ['target' => ManageController::class . '::servicesAction'],
            'serviceEdit' => ['target' => ManageController::class . '::serviceEditAction'],
            'serviceSave' => ['target' => ManageController::class . '::serviceSaveAction', 'methods' => ['POST']],
            'serviceDelete' => ['target' => ManageController::class . '::serviceDeleteAction', 'methods' => ['POST']],
            'team' => ['target' => ManageController::class . '::teamAction'],
            'resourceEdit' => ['target' => ManageController::class . '::resourceEditAction'],
            'resourceSave' => ['target' => ManageController::class . '::resourceSaveAction', 'methods' => ['POST']],
            'resourceDelete' => ['target' => ManageController::class . '::resourceDeleteAction', 'methods' => ['POST']],
            'absences' => ['target' => ManageController::class . '::absencesAction'],
            'absenceSave' => ['target' => ManageController::class . '::absenceSaveAction', 'methods' => ['POST']],
            'absenceDelete' => ['target' => ManageController::class . '::absenceDeleteAction', 'methods' => ['POST']],
            'mails' => ['target' => ManageController::class . '::mailsAction'],
            'mailEdit' => ['target' => ManageController::class . '::mailEditAction', 'methods' => ['POST']],
            'mailReset' => ['target' => ManageController::class . '::mailResetAction', 'methods' => ['POST']],
            'mailPreview' => ['target' => ManageController::class . '::mailPreviewAction'],
            'settings' => ['target' => ManageController::class . '::settingsAction'],
            'settingsSave' => ['target' => ManageController::class . '::settingsSaveAction', 'methods' => ['POST']],
            'move' => ['target' => ManageController::class . '::moveAction', 'methods' => ['POST']],
        ],
    ],
];
