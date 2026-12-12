<?php

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

$cType = ExtensionUtility::registerPlugin(
    'Slotwise',
    'Booking',
    'Online-Terminbuchung',
    'slotwise-plugin',
    'plugins',
    'Kunden wählen Leistung, Dauer und freie Zeit und buchen bzw. fragen an. Einstellungen in der Site-Konfiguration unter „Terminbuchung“.',
);
$GLOBALS['TCA']['tt_content']['types'][$cType]['showitem'] =
    '--div--;core.form.tabs:general, --palette--;;general, header, --div--;core.form.tabs:appearance, --palette--;;frames, --div--;core.form.tabs:access, --palette--;;hidden';
