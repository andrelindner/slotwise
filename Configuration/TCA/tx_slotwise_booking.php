<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking',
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
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.start',
            'config' => ['type' => 'datetime', 'required' => true],
        ],
        'end' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.end',
            'config' => ['type' => 'datetime', 'required' => true],
        ],
        'buffer' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.buffer',
            'config' => ['type' => 'number', 'size' => 5, 'default' => 0],
        ],
        'status' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status.description',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status.0', 'value' => 0],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status.1', 'value' => 1],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status.2', 'value' => 2],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.status.3', 'value' => 3],
                ],
                'default' => 0,
            ],
        ],
        'service' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.service',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_slotwise_service',
                'foreign_table_where' => 'ORDER BY tx_slotwise_service.sorting',
            ],
        ],
        'service_title' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.service_title',
            'config' => ['type' => 'input', 'size' => 40, 'readOnly' => true],
        ],
        'variant' => ['config' => ['type' => 'passthrough']],
        'resource' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.resource',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_slotwise_resource',
                'foreign_table_where' => 'ORDER BY tx_slotwise_resource.sorting',
            ],
        ],
        'name' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.name',
            'config' => ['type' => 'input', 'size' => 30, 'required' => true],
        ],
        'email' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.email',
            'config' => ['type' => 'email', 'size' => 30],
        ],
        'phone' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.phone',
            'config' => ['type' => 'input', 'size' => 20],
        ],
        'note' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.note',
            'config' => ['type' => 'text', 'rows' => 3, 'cols' => 40],
        ],
        'page' => ['config' => ['type' => 'passthrough']],
        'token' => ['config' => ['type' => 'passthrough']],
        'admin_token' => ['config' => ['type' => 'passthrough']],
        'source' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.source',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'readOnly' => true,
                'items' => [
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.source.website', 'value' => ''],
                    ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.source.backend', 'value' => 'backend'],
                ],
            ],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'status, --palette--;;time, service, service_title, resource, source, --div--;Kunde, name, email, phone, note'],
    ],
    'palettes' => [
        'time' => ['label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_booking.palette.time', 'showitem' => 'start, end, buffer'],
    ],
];
