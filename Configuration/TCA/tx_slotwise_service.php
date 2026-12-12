<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'enablecolumns' => ['disabled' => 'hidden'],
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
        'searchFields' => 'title,description',
    ],
    'columns' => [
        'title' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.title',
            'config' => ['type' => 'input', 'size' => 40, 'max' => 255, 'required' => true],
        ],
        'description' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.description',
            'config' => ['type' => 'text', 'rows' => 3, 'cols' => 40],
        ],
        'variants' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.variants',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.variants.description',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_slotwise_variant',
                'foreign_field' => 'service',
                'foreign_sortby' => 'sorting',
                'minitems' => 1,
                'appearance' => [
                    'collapseAll' => true,
                    'useSortable' => true,
                    'showAllLocalizationLink' => false,
                    'newRecordLinkTitle' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.variants.add',
                ],
            ],
        ],
        'buffer' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.buffer',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.buffer.description',
            'config' => ['type' => 'number', 'size' => 5, 'range' => ['lower' => 0, 'upper' => 240], 'nullable' => true, 'default' => null],
        ],
        'resources' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.resources',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_service.resources.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectCheckBox',
                'foreign_table' => 'tx_slotwise_resource',
                'foreign_table_where' => 'AND {#tx_slotwise_resource}.{#pid} = ###CURRENT_PID### ORDER BY tx_slotwise_resource.sorting',
            ],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'title, description, variants, buffer, resources, --div--;core.form.tabs:access, hidden'],
    ],
];
