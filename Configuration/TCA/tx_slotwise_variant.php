<?php

return [
    'ctrl' => [
        'title' => 'Dauer und Preis',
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
            'label' => 'Dauer (Minuten)',
            'config' => ['type' => 'number', 'size' => 5, 'range' => ['lower' => 5, 'upper' => 600], 'default' => 60, 'required' => true],
        ],
        'label' => [
            'label' => 'Bezeichnung (optional)',
            'description' => 'Leer = „60 Min.“. Sonst z. B. „Teilbehandlung Rücken“.',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255],
        ],
        'price' => [
            'label' => 'Preis (Anzeige)',
            'description' => 'Wird nur angezeigt, z. B. „53 €“.',
            'config' => ['type' => 'input', 'size' => 10, 'max' => 64],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'duration, label, price, hidden'],
    ],
];
