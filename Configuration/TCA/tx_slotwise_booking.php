<?php

return [
    'ctrl' => [
        'title' => 'Buchung',
        'label' => 'start',
        'label_alt' => 'name,service_title',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'start DESC',
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
        'searchFields' => 'name,email,phone,service_title,note',
    ],
    'columns' => [
        'start' => [
            'label' => 'Beginn',
            'config' => ['type' => 'datetime', 'required' => true],
        ],
        'end' => [
            'label' => 'Ende',
            'config' => ['type' => 'datetime', 'required' => true],
        ],
        'buffer' => [
            'label' => 'Pufferzeit danach (Minuten)',
            'config' => ['type' => 'number', 'size' => 5, 'default' => 0],
        ],
        'status' => [
            'label' => 'Status',
            'description' => 'Wechsel auf „bestätigt“ oder „abgesagt“ schickt dem Kunden eine E-Mail.',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'angefragt', 'value' => 0],
                    ['label' => 'bestätigt', 'value' => 1],
                    ['label' => 'abgesagt (durch uns)', 'value' => 2],
                    ['label' => 'storniert (durch Kunde)', 'value' => 3],
                ],
                'default' => 0,
            ],
        ],
        'service' => [
            'label' => 'Leistung',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_slotwise_service',
                'foreign_table_where' => 'ORDER BY tx_slotwise_service.sorting',
            ],
        ],
        'service_title' => [
            'label' => 'Leistung (wie gebucht)',
            'config' => ['type' => 'input', 'size' => 40, 'readOnly' => true],
        ],
        'variant' => ['config' => ['type' => 'passthrough']],
        'resource' => [
            'label' => 'Ressource',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_slotwise_resource',
                'foreign_table_where' => 'ORDER BY tx_slotwise_resource.sorting',
            ],
        ],
        'name' => [
            'label' => 'Name',
            'config' => ['type' => 'input', 'size' => 30, 'required' => true],
        ],
        'email' => [
            'label' => 'E-Mail',
            'config' => ['type' => 'email', 'size' => 30],
        ],
        'phone' => [
            'label' => 'Telefon',
            'config' => ['type' => 'input', 'size' => 20],
        ],
        'note' => [
            'label' => 'Nachricht',
            'config' => ['type' => 'text', 'rows' => 3, 'cols' => 40],
        ],
        'page' => ['config' => ['type' => 'passthrough']],
        'token' => ['config' => ['type' => 'passthrough']],
        'admin_token' => ['config' => ['type' => 'passthrough']],
        'source' => [
            'label' => 'Eingetragen über',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'readOnly' => true,
                'items' => [
                    ['label' => 'Website', 'value' => ''],
                    ['label' => 'Backend (Kalender)', 'value' => 'backend'],
                ],
            ],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'status, --palette--;;time, service, service_title, resource, source, --div--;Kunde, name, email, phone, note'],
    ],
    'palettes' => [
        'time' => ['label' => 'Termin', 'showitem' => 'start, end, buffer'],
    ],
];
