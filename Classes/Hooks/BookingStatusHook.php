<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Hooks;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;
use AndreLindner\Slotwise\Service\Notifier;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * Wird eine Buchung im Backend auf „bestätigt“ oder „abgesagt“ gesetzt, bekommt der Kunde eine E-Mail.
 */
final class BookingStatusHook
{
    private array $previous = [];

    public function __construct(
        private readonly Store $store,
        private readonly Notifier $notifier,
        private readonly SiteFinder $siteFinder,
    ) {}

    public function processDatamap_preProcessFieldArray(array $fieldArray, string $table, $id, DataHandler $dataHandler): void
    {
        if ($table === 'tx_slotwise_booking' && is_numeric($id) && array_key_exists('status', $fieldArray)) {
            $this->previous[(int)$id] = (int)($this->store->row($table, (int)$id)['status'] ?? -1);
        }
    }

    public function processDatamap_afterDatabaseOperations(string $status, string $table, $id, array $fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== 'tx_slotwise_booking' || $status !== 'update' || !array_key_exists('status', $fieldArray)) {
            return;
        }
        $new = (int)$fieldArray['status'];
        if (($this->previous[(int)$id] ?? -1) === $new || !in_array($new, [Status::CONFIRMED, Status::DECLINED], true)) {
            return;
        }
        $booking = $this->store->row($table, (int)$id);
        if ($booking === null) {
            return;
        }
        try {
            $site = $this->siteFinder->getSiteByPageId((int)$booking['page'] ?: (int)$booking['pid']);
        } catch (\Throwable) {
            return;
        }
        $this->notifier->statusChanged(Config::fromSite($site), $booking);
    }
}
