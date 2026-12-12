<?php

return [
    'ctrl' => [
        'title' => 'Ressource (Person, Raum, Liege …)',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'enablecolumns' => ['disabled' => 'hidden'],
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
        'searchFields' => 'title',
    ],
    'columns' => [
        'title' => [
            'label' => 'Name',
            'description' => 'Wird Kunden nur angezeigt, wenn die Auswahl in den Einstellungen eingeschaltet ist.',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255, 'required' => true],
        ],
        'email' => [
            'label' => 'E-Mail für Benachrichtigungen (optional)',
            'description' => 'Bekommt zusätzlich eine Mail bei neuen Buchungen dieser Ressource.',
            'config' => ['type' => 'email', 'size' => 30],
        ],
        'hours' => [
            'label' => 'Buchbare Zeiten pro Wochentag',
            'description' => 'Mehrere Zeilen pro Tag sind möglich, z. B. für eine Mittagspause.',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_slotwise_hours',
                'foreign_field' => 'resource',
                'foreign_default_sortby' => 'weekday, start_time',
                'appearance' => [
                    'collapseAll' => false,
                    'newRecordLinkTitle' => 'Zeit hinzufügen',
                ],
            ],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'title, email, hours, --div--;core.form.tabs:access, hidden'],
    ],
];
