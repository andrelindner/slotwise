<?php

return [
    'ctrl' => [
        'title' => 'Schließtag / Abwesenheit',
        'label' => 'title',
        'label_alt' => 'date_from,date_to',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'date_from DESC',
        'enablecolumns' => ['disabled' => 'hidden'],
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
        'searchFields' => 'title',
    ],
    'columns' => [
        'title' => [
            'label' => 'Anlass',
            'description' => 'Z. B. „Weihnachten“ oder „Urlaub“. Nur intern.',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255, 'required' => true],
        ],
        'date_from' => [
            'label' => 'von (Tag)',
            'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true],
        ],
        'date_to' => [
            'label' => 'bis einschließlich (Tag, leer = nur ein Tag)',
            'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'nullable' => true],
        ],
        'resource' => [
            'label' => 'Betrifft',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => 'alle (ganzer Betrieb geschlossen)', 'value' => 0]],
                'foreign_table' => 'tx_slotwise_resource',
                'foreign_table_where' => 'AND {#tx_slotwise_resource}.{#pid} = ###CURRENT_PID### ORDER BY tx_slotwise_resource.sorting',
                'default' => 0,
            ],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'title, --palette--;;dates, resource'],
    ],
    'palettes' => [
        'dates' => ['showitem' => 'date_from, date_to'],
    ],
];
