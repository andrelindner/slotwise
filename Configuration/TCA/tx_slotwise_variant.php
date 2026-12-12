<?php

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant',
        'label' => 'duration',
        'label_alt' => 'label,price',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'hideTable' => true,
        'enablecolumns' => ['disabled' => 'hidden'],
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
    ],
    'columns' => [
        'service' => ['config' => ['type' => 'passthrough']],
        'duration' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant.duration',
            'config' => ['type' => 'number', 'size' => 5, 'range' => ['lower' => 5, 'upper' => 600], 'default' => 60, 'required' => true],
        ],
        'label' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant.label',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant.label.description',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255],
        ],
        'price' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant.price',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_variant.price.description',
            'config' => ['type' => 'input', 'size' => 10, 'max' => 64],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'duration, label, price, hidden'],
    ],
];
