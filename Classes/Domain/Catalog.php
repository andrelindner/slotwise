<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;

/**
 * Pflege von Leistungen, Ressourcen (Team, Räume) und Schließtagen im Backend-Modul.
 * Liest auch inaktive (hidden) Einträge, damit sie im Modul wieder aktiviert werden können.
 */
final class Catalog
{
    public function __construct(private readonly ConnectionPool $pool) {}

    // --- Leistungen ---------------------------------------------------------------------------

    public function services(int $pid): array
    {
        $services = $this->qb('tx_slotwise_service')->select('*')->from('tx_slotwise_service')
            ->where('pid = ' . $pid)->orderBy('sorting')->executeQuery()->fetchAllAssociative();
        $variants = $services === [] ? [] : $this->variantsOf(array_map('intval', array_column($services, 'uid')));
        foreach ($services as &$service) {
            $service['variants'] = array_values(array_filter($variants, fn($v) => (int)$v['service'] === (int)$service['uid']));
            $service['resourceIds'] = array_values(array_filter(array_map('intval', explode(',', (string)$service['resources']))));
        }
        return $services;
    }

    public function service(int $pid, int $uid): ?array
    {
        foreach ($this->services($pid) as $service) {
            if ((int)$service['uid'] === $uid) {
                return $service;
            }
        }
        return null;
    }

    /**
     * @param array $variants Liste aus ['uid' => int, 'duration' => int, 'price' => string, 'label' => string]
     */
    public function saveService(int $pid, int $uid, array $data, array $variants): int
    {
        $now = time();
        $db = $this->db('tx_slotwise_service');
        $data['tstamp'] = $now;
        $data['variants'] = count($variants);
        if ($uid > 0) {
            $db->update('tx_slotwise_service', $data, ['uid' => $uid, 'pid' => $pid]);
        } else {
            $db->insert('tx_slotwise_service', $data + ['pid' => $pid, 'crdate' => $now, 'sorting' => $this->nextSorting('tx_slotwise_service', $pid)]);
            $uid = (int)$db->lastInsertId();
        }
        $vdb = $this->db('tx_slotwise_variant');
        $keep = [];
        foreach (array_values($variants) as $i => $variant) {
            $row = [
                'duration' => (int)$variant['duration'],
                'price' => (string)$variant['price'],
                'label' => (string)$variant['label'],
                'sorting' => ($i + 1) * 256,
                'tstamp' => $now,
                'hidden' => 0,
            ];
            if ((int)$variant['uid'] > 0) {
                $vdb->update('tx_slotwise_variant', $row, ['uid' => (int)$variant['uid'], 'service' => $uid]);
                $keep[] = (int)$variant['uid'];
            } else {
                $vdb->insert('tx_slotwise_variant', $row + ['pid' => $pid, 'service' => $uid, 'crdate' => $now]);
                $keep[] = (int)$vdb->lastInsertId();
            }
        }
        // Entfernte Dauern als gelöscht markieren (Buchungen behalten ihren Text)
        $qb = $this->pool->getQueryBuilderForTable('tx_slotwise_variant');
        $qb->update('tx_slotwise_variant')->set('deleted', 1)->set('tstamp', $now)
            ->where($qb->expr()->eq('service', $qb->createNamedParameter($uid, Connection::PARAM_INT)));
        if ($keep !== []) {
            $qb->andWhere($qb->expr()->notIn('uid', $qb->createNamedParameter($keep, Connection::PARAM_INT_ARRAY)));
        }
        $qb->executeStatement();
        return $uid;
    }

    public function deleteService(int $pid, int $uid): void
    {
        $this->db('tx_slotwise_service')->update('tx_slotwise_service', ['deleted' => 1, 'tstamp' => time()], ['uid' => $uid, 'pid' => $pid]);
        $this->db('tx_slotwise_variant')->update('tx_slotwise_variant', ['deleted' => 1, 'tstamp' => time()], ['service' => $uid]);
    }

    // --- Team und Räume -----------------------------------------------------------------------

    public function resources(int $pid): array
    {
        $resources = $this->qb('tx_slotwise_resource')->select('*')->from('tx_slotwise_resource')
            ->where('pid = ' . $pid)->orderBy('sorting')->executeQuery()->fetchAllAssociative();
        if ($resources === []) {
            return [];
        }
        $qb = $this->qb('tx_slotwise_hours');
        $hours = $qb->select('*')->from('tx_slotwise_hours')
            ->where($qb->expr()->in('resource', $qb->createNamedParameter(array_map('intval', array_column($resources, 'uid')), Connection::PARAM_INT_ARRAY)))
            ->orderBy('weekday')->addOrderBy('start_time')->executeQuery()->fetchAllAssociative();
        foreach ($resources as &$resource) {
            $resource['hours'] = array_values(array_filter($hours, fn($h) => (int)$h['resource'] === (int)$resource['uid']));
        }
        return $resources;
    }

    public function resource(int $pid, int $uid): ?array
    {
        foreach ($this->resources($pid) as $resource) {
            if ((int)$resource['uid'] === $uid) {
                return $resource;
            }
        }
        return null;
    }

    /**
     * @param array<int, array<int, array{0: string, 1: string}>> $hours Wochentag (1–7) => Liste von [von, bis] als „HH:MM“
     */
    public function saveResource(int $pid, int $uid, array $data, array $hours): int
    {
        $now = time();
        $db = $this->db('tx_slotwise_resource');
        $data['tstamp'] = $now;
        $data['hours'] = array_sum(array_map('count', $hours));
        if ($uid > 0) {
            $db->update('tx_slotwise_resource', $data, ['uid' => $uid, 'pid' => $pid]);
        } else {
            $db->insert('tx_slotwise_resource', $data + ['pid' => $pid, 'crdate' => $now, 'sorting' => $this->nextSorting('tx_slotwise_resource', $pid)]);
            $uid = (int)$db->lastInsertId();
        }
        $hdb = $this->db('tx_slotwise_hours');
        $hdb->delete('tx_slotwise_hours', ['resource' => $uid]);
        foreach ($hours as $weekday => $ranges) {
            foreach ($ranges as [$from, $to]) {
                $hdb->insert('tx_slotwise_hours', ['pid' => $pid, 'resource' => $uid, 'weekday' => (int)$weekday,
                    'start_time' => $from . ':00', 'end_time' => $to . ':00', 'tstamp' => $now, 'crdate' => $now]);
            }
        }
        return $uid;
    }

    public function deleteResource(int $pid, int $uid): void
    {
        $this->db('tx_slotwise_resource')->update('tx_slotwise_resource', ['deleted' => 1, 'tstamp' => time()], ['uid' => $uid, 'pid' => $pid]);
        $this->db('tx_slotwise_hours')->delete('tx_slotwise_hours', ['resource' => $uid]);
    }

    /** Anzahl künftiger aktiver Buchungen einer Ressource */
    public function futureBookings(int $resource): int
    {
        $qb = $this->pool->getQueryBuilderForTable('tx_slotwise_booking');
        return (int)$qb->count('uid')->from('tx_slotwise_booking')
            ->where(
                $qb->expr()->eq('resource', $qb->createNamedParameter($resource, Connection::PARAM_INT)),
                $qb->expr()->in('status', $qb->createNamedParameter(Status::ACTIVE, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->gt('end', $qb->createNamedParameter(time(), Connection::PARAM_INT)),
            )->executeQuery()->fetchOne();
    }

    // --- Urlaub und Schließtage ---------------------------------------------------------------

    /** Schließtage, die heute oder später enden (oder alle) */
    public function closures(int $pid, ?string $fromDate): array
    {
        $rows = $this->qb('tx_slotwise_closure')->select('*')->from('tx_slotwise_closure')
            ->where('pid = ' . $pid)->orderBy('date_from')->executeQuery()->fetchAllAssociative();
        if ($fromDate !== null) {
            $rows = array_filter($rows, fn($c) => ($c['date_to'] ?: $c['date_from']) >= $fromDate);
        }
        return array_values($rows);
    }

    public function saveClosure(int $pid, int $uid, array $data): void
    {
        $now = time();
        $db = $this->db('tx_slotwise_closure');
        $data['tstamp'] = $now;
        if ($uid > 0) {
            $db->update('tx_slotwise_closure', $data, ['uid' => $uid, 'pid' => $pid]);
        } else {
            $db->insert('tx_slotwise_closure', $data + ['pid' => $pid, 'crdate' => $now]);
        }
    }

    public function deleteClosure(int $pid, int $uid): void
    {
        $this->db('tx_slotwise_closure')->update('tx_slotwise_closure', ['deleted' => 1, 'tstamp' => time()], ['uid' => $uid, 'pid' => $pid]);
    }

    // --- Reihenfolge --------------------------------------------------------------------------

    /** Eintrag in der Liste eine Position nach oben (-1) oder unten (+1) schieben */
    public function move(string $table, int $pid, int $uid, int $direction): void
    {
        if (!in_array($table, ['tx_slotwise_service', 'tx_slotwise_resource'], true)) {
            return;
        }
        $rows = $this->qb($table)->select('uid')->from($table)->where('pid = ' . $pid)->orderBy('sorting')->executeQuery()->fetchFirstColumn();
        $rows = array_map('intval', $rows);
        $index = array_search($uid, $rows, true);
        $target = $index === false ? false : $index + ($direction < 0 ? -1 : 1);
        if ($target === false || !isset($rows[$target])) {
            return;
        }
        [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];
        foreach ($rows as $i => $id) {
            $this->db($table)->update($table, ['sorting' => ($i + 1) * 256], ['uid' => $id]);
        }
    }

    private function variantsOf(array $serviceIds): array
    {
        $qb = $this->qb('tx_slotwise_variant');
        return $qb->select('*')->from('tx_slotwise_variant')
            ->where($qb->expr()->in('service', $qb->createNamedParameter($serviceIds, Connection::PARAM_INT_ARRAY)))
            ->orderBy('sorting')->executeQuery()->fetchAllAssociative();
    }

    private function nextSorting(string $table, int $pid): int
    {
        $qb = $this->qb($table);
        return (int)$qb->selectLiteral('MAX(sorting)')->from($table)->where('pid = ' . $pid)->executeQuery()->fetchOne() + 256;
    }

    /** QueryBuilder ohne hidden-Einschränkung, nur gelöschte ausgeblendet */
    private function qb(string $table): QueryBuilder
    {
        $qb = $this->pool->getQueryBuilderForTable($table);
        $qb->getRestrictions()->removeAll()->add(new DeletedRestriction());
        return $qb;
    }

    private function db(string $table): Connection
    {
        return $this->pool->getConnectionForTable($table);
    }
}
