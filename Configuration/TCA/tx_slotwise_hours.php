<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours',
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
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.1', 'value' => 1],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.2', 'value' => 2],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.3', 'value' => 3],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.4', 'value' => 4],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.5', 'value' => 5],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.6', 'value' => 6],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.weekday.7', 'value' => 7],
                ],
            ],
        ],
        'start_time' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.start_time',
            'config' => ['type' => 'datetime', 'format' => 'time', 'dbType' => 'time', 'required' => true],
        ],
        'end_time' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_hours.end_time',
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
