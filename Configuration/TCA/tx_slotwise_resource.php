<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource',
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
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.title',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.title.description',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255, 'required' => true],
        ],
        'email' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.email',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.email.description',
            'config' => ['type' => 'email', 'size' => 30],
        ],
        'hours' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.hours',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_resource.hours.description',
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
