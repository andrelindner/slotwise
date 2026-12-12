<?php

declare(strict_types=1);

use AndreLindner\Slotwise\Controller\BookingController;
use AndreLindner\Slotwise\Hooks\BookingStatusHook;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'Slotwise',
    'Booking',
    [BookingController::class => 'list, slots, form, create, done, cancel, manage'],
    [BookingController::class => 'list, slots, form, create, done, cancel, manage'],
);

// Statusänderung einer Buchung im Backend: Kunde per E-Mail benachrichtigen
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['slotwise'] = BookingStatusHook::class;

// Editor-Voreinstellung für die Texte der Termin-E-Mails (fett, kursiv, Listen, Links)
$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['slotwise_mail'] ??= 'EXT:slotwise/Configuration/RTE/Mail.yaml';
