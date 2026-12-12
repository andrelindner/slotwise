<?php

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

$cType = ExtensionUtility::registerPlugin(
    'Slotwise',
    'Booking',
    'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:plugin.title',
    'slotwise-plugin',
    'plugins',
    'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:plugin.description',
);
$GLOBALS['TCA']['tt_content']['types'][$cType]['showitem'] =
    '--div--;core.form.tabs:general, --palette--;;general, header, --div--;core.form.tabs:appearance, --palette--;;frames, --div--;core.form.tabs:access, --palette--;;hidden';
