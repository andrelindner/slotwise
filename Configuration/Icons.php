<?php

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
    'slotwise-plugin' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
    ],
    'slotwise-module' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:slotwise/Resources/Public/Icons/Module.svg',
    ],
];
