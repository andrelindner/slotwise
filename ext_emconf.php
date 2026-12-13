<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Slotwise – online appointment booking',
    'description' => 'Online appointment booking: services with duration and price, staff or rooms with weekly hours, free time slots, e-mail notifications with calendar files and a backend calendar.',
    'category' => 'plugin',
    'author' => 'André Lindner',
    'state' => 'beta',
    'version' => '0.1.1',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.99.99',
            'php' => '8.2.0-8.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
