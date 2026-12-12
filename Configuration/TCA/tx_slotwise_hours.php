<?php

return [
    'ctrl' => [
        'title' => 'Buchbare Zeit',
        'label' => 'weekday',
        'label_alt' => 'start_time,end_time',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'hideTable' => true,
        'default_sortby' => 'weekday, start_time',
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
    ],
    'columns' => [
        'resource' => ['config' => ['type' => 'passthrough']],
        'weekday' => [
            'label' => 'Wochentag',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Montag', 'value' => 1],
                    ['label' => 'Dienstag', 'value' => 2],
                    ['label' => 'Mittwoch', 'value' => 3],
                    ['label' => 'Donnerstag', 'value' => 4],
                    ['label' => 'Freitag', 'value' => 5],
                    ['label' => 'Samstag', 'value' => 6],
                    ['label' => 'Sonntag', 'value' => 7],
                ],
            ],
        ],
        'start_time' => [
            'label' => 'von',
            'config' => ['type' => 'datetime', 'format' => 'time', 'dbType' => 'time', 'required' => true],
        ],
        'end_time' => [
            'label' => 'bis',
            'config' => ['type' => 'datetime', 'format' => 'time', 'dbType' => 'time', 'required' => true],
        ],
    ],
    'types' => [
        '0' => ['showitem' => '--palette--;;times'],
    ],
    'palettes' => [
        'times' => ['showitem' => 'weekday, start_time, end_time'],
    ],
];
