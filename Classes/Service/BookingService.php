<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Service;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;

/**
 * Legt Buchungen an und ändert ihren Status, jeweils mit E-Mail-Benachrichtigung.
 */
final class BookingService
{
    public function __construct(
        private readonly Store $store,
        private readonly Availability $availability,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @throws SlotTakenException wenn die Zeit inzwischen vergeben ist
     */
    public function create(Config $config, int $pid, int $page, array $variant, int $start, int $resource, array $customer): array
    {
        $this->store->lock();
        try {
            $free = $this->availability->freeResourcesAt($config, $pid, $variant, $start, $resource);
            if ($free === []) {
                throw new SlotTakenException('Zeit nicht mehr frei', 1733500001);
            }
            $service = $variant['serviceRecord'];
            $title = $service['title'] . ', ' . $variant['displayLabel'];
            $data = [
                'pid' => $pid,
                'page' => $page,
                'start' => $start,
                'end' => $start + (int)$variant['duration'] * 60,
                'buffer' => $config->bufferFor($service),
                'status' => $config->isInstant() ? Status::CONFIRMED : Status::REQUESTED,
                'service' => (int)$service['uid'],
                'variant' => (int)$variant['uid'],
                'resource' => $free[0],
                'service_title' => mb_substr($title, 0, 255),
                'name' => $customer['name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'note' => $customer['note'],
                'token' => bin2hex(random_bytes(16)),
                'admin_token' => bin2hex(random_bytes(16)),
            ];
            $data['uid'] = $this->store->insertBooking($data);
        } finally {
            $this->store->unlock();
        }
        $this->notifier->created($config, $data);
        return $data;
    }

    /** Status durch Salon (Link aus der E-Mail) oder Kunde (Storno-Link) ändern */
    public function changeStatus(Config $config, array $booking, int $status): array
    {
        $this->store->updateBooking((int)$booking['uid'], ['status' => $status]);
        $booking['status'] = $status;
        if ($status === Status::CANCELLED) {
            $this->notifier->cancelledByCustomer($config, $booking);
        } else {
            $this->notifier->statusChanged($config, $booking);
        }
        return $booking;
    }

    /**
     * Termin im Backend eintragen (Telefon, Laufkundschaft): sofort bestätigt.
     *
     * @throws SlotTakenException wenn die Zeit belegt ist oder außerhalb der Arbeitszeit liegt und das nicht erlaubt wurde
     */
    public function createByStaff(Config $config, int $pid, array $variant, int $start, int $resource, array $customer, bool $notify, bool $allowOutside): array
    {
        $service = $variant['serviceRecord'];
        $end = $start + (int)$variant['duration'] * 60;
        $buffer = $config->bufferFor($service);
        $this->store->lock();
        try {
            $this->assertFree($config, $pid, $resource, $start, $end, $buffer, 0, $allowOutside);
            $data = [
                'pid' => $pid,
                'page' => 0,
                'start' => $start,
                'end' => $end,
                'buffer' => $buffer,
                'status' => Status::CONFIRMED,
                'service' => (int)$service['uid'],
                'variant' => (int)$variant['uid'],
                'resource' => $resource,
                'service_title' => mb_substr($service['title'] . ', ' . $variant['displayLabel'], 0, 255),
                'name' => $customer['name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'note' => $customer['note'],
                'source' => 'backend',
                'token' => bin2hex(random_bytes(16)),
                'admin_token' => bin2hex(random_bytes(16)),
            ];
            $data['uid'] = $this->store->insertBooking($data);
        } finally {
            $this->store->unlock();
        }
        if ($notify) {
            $this->notifier->statusChanged($config, $data);
        }
        return $data;
    }

    /**
     * Termin im Backend ändern (Zeit, Ressource, Leistung, Kundendaten).
     * Bei geänderter Zeit wird die Kundin auf Wunsch informiert.
     *
     * @throws SlotTakenException
     */
    public function updateByStaff(Config $config, array $booking, array $variant, int $start, int $resource, array $customer, bool $notify, bool $allowOutside): array
    {
        $service = $variant['serviceRecord'];
        $end = $start + (int)$variant['duration'] * 60;
        $buffer = $config->bufferFor($service);
        $moved = $start !== (int)$booking['start'] || $end !== (int)$booking['end'] || $resource !== (int)$booking['resource'];
        $this->store->lock();
        try {
            if ($moved && in_array((int)$booking['status'], Status::ACTIVE, true)) {
                $this->assertFree($config, (int)$booking['pid'], $resource, $start, $end, $buffer, (int)$booking['uid'], $allowOutside);
            }
            $data = [
                'start' => $start,
                'end' => $end,
                'buffer' => $buffer,
                'service' => (int)$service['uid'],
                'variant' => (int)$variant['uid'],
                'resource' => $resource,
                'service_title' => mb_substr($service['title'] . ', ' . $variant['displayLabel'], 0, 255),
            ] + $customer;
            $this->store->updateBooking((int)$booking['uid'], $data);
        } finally {
            $this->store->unlock();
        }
        $booking = $data + $booking;
        if ($notify && $moved && in_array((int)$booking['status'], Status::ACTIVE, true)) {
            $this->notifier->moved($config, $booking);
        }
        return $booking;
    }

    /** Status im Backend setzen; Mail an die Kundin nur bei Bestätigung oder Absage und wenn gewünscht */
    public function setStatusByStaff(Config $config, array $booking, int $status, bool $notify): array
    {
        $this->store->updateBooking((int)$booking['uid'], ['status' => $status]);
        $booking['status'] = $status;
        if ($notify) {
            $this->notifier->statusChanged($config, $booking);
        }
        return $booking;
    }

    /** @throws SlotTakenException */
    private function assertFree(Config $config, int $pid, int $resource, int $start, int $end, int $buffer, int $exclude, bool $allowOutside): void
    {
        $check = $this->availability->check($config, $pid, $resource, $start, $end, $buffer, $exclude);
        if ($check['conflict']) {
            throw new SlotTakenException('Die Zeit überschneidet sich mit einem anderen Termin (inklusive Pufferzeit).', 1733600001);
        }
        if (!$allowOutside && ($check['closed'] || $check['outsideHours'])) {
            throw new SlotTakenException($check['closed']
                ? 'An diesem Tag ist ein Schließtag oder Urlaub eingetragen.'
                : 'Die Zeit liegt außerhalb der Arbeitszeit.', 1733600002);
        }
    }

    public function canCancel(Config $config, array $booking): bool
    {
        return in_array((int)$booking['status'], Status::ACTIVE, true)
            && (int)$booking['start'] - $config->cancelHours() * 3600 > time();
    }
}
