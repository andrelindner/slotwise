<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure',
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
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.title',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.title.description',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255, 'required' => true],
        ],
        'date_from' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.date_from',
            'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true],
        ],
        'date_to' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.date_to',
            'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'nullable' => true],
        ],
        'resource' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.resource',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_closure.resource.all', 'value' => 0]],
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
