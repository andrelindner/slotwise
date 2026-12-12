<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Service;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Store;

/**
 * Berechnet freie Startzeiten aus Wochenzeiten, Schließtagen und bestehenden Buchungen.
 */
final class Availability
{
    public function __construct(private readonly Store $store) {}

    /**
     * Ressourcen, die eine Leistung übernehmen können.
     */
    public function resourcesFor(Config $config, int $pid, array $service, int $onlyResource = 0): array
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)($service['resources'] ?? '')))));
        if ($onlyResource > 0) {
            if ($ids !== [] && !in_array($onlyResource, $ids, true)) {
                return [];
            }
            $ids = [$onlyResource];
        }
        return $this->store->resources($pid, $ids);
    }

    /**
     * Freie Zeiten für $days Tage ab $from.
     *
     * @return array<string, array<int, int[]>> ['Y-m-d' => [Startzeit => [Ressourcen-uids]]]
     */
    public function slots(Config $config, int $pid, array $variant, \DateTimeImmutable $from, int $days, int $onlyResource = 0): array
    {
        $tz = $config->timezone();
        $service = $variant['serviceRecord'];
        $duration = (int)$variant['duration'] * 60;
        $buffer = $config->bufferFor($service) * 60;
        $step = $config->interval() * 60;
        $earliest = time() + $config->leadMinutes() * 60;
        $today = new \DateTimeImmutable('today', $tz);
        $lastDay = $today->modify('+' . $config->horizonDays() . ' days')->format('Y-m-d');

        $from = $from->setTimezone($tz)->setTime(0, 0);
        $to = $from->modify('+' . $days . ' days');
        $resources = $this->resourcesFor($config, $pid, $service, $onlyResource);
        $closures = $this->store->closures($pid, $from->format('Y-m-d'), $to->format('Y-m-d'));
        $bookings = $this->store->activeBookings(array_map('intval', array_column($resources, 'uid')), $from->getTimestamp(), $to->getTimestamp() + 86400);

        $result = [];
        for ($day = $from; $day < $to; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $result[$date] = [];
            if ($date > $lastDay || $date < $today->format('Y-m-d')) {
                continue;
            }
            $weekday = (int)$day->format('N');
            foreach ($resources as $resource) {
                $rid = (int)$resource['uid'];
                if ($this->isClosed($closures, $date, $rid)) {
                    continue;
                }
                foreach ($resource['hours'] as $hours) {
                    if ((int)$hours['weekday'] !== $weekday || !$hours['start_time'] || !$hours['end_time']) {
                        continue;
                    }
                    $open = $this->at($day, (string)$hours['start_time']);
                    $close = $this->at($day, (string)$hours['end_time']);
                    for ($t = $open; $t + $duration <= $close; $t += $step) {
                        if ($t < $earliest || $this->collides($bookings, $rid, $t, $t + $duration + $buffer)) {
                            continue;
                        }
                        $result[$date][$t][] = $rid;
                    }
                }
            }
            ksort($result[$date]);
            $result[$date] = array_map(fn($ids) => array_values(array_unique($ids)), $result[$date]);
        }
        return $result;
    }

    /**
     * Prüft eine einzelne Startzeit und liefert die freien Ressourcen.
     * @return int[]
     */
    public function freeResourcesAt(Config $config, int $pid, array $variant, int $start, int $onlyResource = 0): array
    {
        $day = (new \DateTimeImmutable('@' . $start))->setTimezone($config->timezone());
        $slots = $this->slots($config, $pid, $variant, $day, 1, $onlyResource);
        return $slots[$day->format('Y-m-d')][$start] ?? [];
    }

    /**
     * Prüft eine frei gewählte Zeit für Eintragungen im Backend (ohne Vorlauf und Buchungshorizont).
     *
     * @return array{conflict: bool, closed: bool, outsideHours: bool}
     */
    public function check(Config $config, int $pid, int $resource, int $start, int $end, int $bufferMinutes, int $exclude = 0): array
    {
        $tz = $config->timezone();
        $day = (new \DateTimeImmutable('@' . $start))->setTimezone($tz)->setTime(0, 0);
        $date = $day->format('Y-m-d');
        $bookings = $this->store->activeBookings([$resource], $day->getTimestamp(), $day->modify('+1 day')->getTimestamp() + 86400, $exclude);
        $closures = $this->store->closures($pid, $date, $date);
        $inside = false;
        foreach ($this->store->resources($pid, [$resource])[0]['hours'] ?? [] as $hours) {
            if ((int)$hours['weekday'] === (int)$day->format('N') && $hours['start_time'] && $hours['end_time']
                && $this->at($day, (string)$hours['start_time']) <= $start && $end <= $this->at($day, (string)$hours['end_time'])) {
                $inside = true;
            }
        }
        return [
            'conflict' => $this->collides($bookings, $resource, $start, $end + $bufferMinutes * 60),
            'closed' => $this->isClosed($closures, $date, $resource),
            'outsideHours' => !$inside,
        ];
    }

    private function isClosed(array $closures, string $date, int $resource): bool
    {
        foreach ($closures as $c) {
            $until = $c['date_to'] ?: $c['date_from'];
            if ($c['date_from'] <= $date && $until >= $date && ((int)$c['resource'] === 0 || (int)$c['resource'] === $resource)) {
                return true;
            }
        }
        return false;
    }

    private function collides(array $bookings, int $resource, int $start, int $end): bool
    {
        foreach ($bookings as $b) {
            if ((int)$b['resource'] === $resource && (int)$b['start'] < $end && $start < (int)$b['end'] + (int)$b['buffer'] * 60) {
                return true;
            }
        }
        return false;
    }

    /** Zeitpunkt „HH:MM(:SS)“ an einem Tag */
    public function at(\DateTimeImmutable $day, string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);
        return $day->setTime($h, $m)->getTimestamp();
    }
}
