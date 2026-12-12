<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;

/**
 * Datenbankzugriff der Terminbuchung.
 */
final class Store
{
    public function __construct(private readonly ConnectionPool $pool) {}

    /** Leistungen mit ihren Varianten (Dauer/Preis) */
    public function services(int $pid): array
    {
        $qb = $this->qb('tx_slotwise_service');
        $services = $qb->select('*')->from('tx_slotwise_service')
            ->where($qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)))
            ->orderBy('sorting')->executeQuery()->fetchAllAssociative();
        if ($services === []) {
            return [];
        }
        $qb = $this->qb('tx_slotwise_variant');
        $variants = $qb->select('*')->from('tx_slotwise_variant')
            ->where($qb->expr()->in('service', $qb->createNamedParameter(array_column($services, 'uid'), Connection::PARAM_INT_ARRAY)))
            ->orderBy('sorting')->executeQuery()->fetchAllAssociative();
        foreach ($services as &$service) {
            $service['variants'] = [];
            foreach ($variants as $variant) {
                if ((int)$variant['service'] === (int)$service['uid']) {
                    $variant['displayLabel'] = Format::variantLabel($variant);
                    $service['variants'][] = $variant;
                }
            }
        }
        return array_values(array_filter($services, fn($s) => $s['variants'] !== []));
    }

    /** Variante samt Leistung, oder null */
    public function variant(int $uid): ?array
    {
        $qb = $this->qb('tx_slotwise_variant');
        $variant = $qb->select('*')->from('tx_slotwise_variant')
            ->where($qb->expr()->eq('uid', $qb->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()->fetchAssociative();
        if (!$variant) {
            return null;
        }
        $service = $this->row('tx_slotwise_service', (int)$variant['service']);
        if (!$service) {
            return null;
        }
        $variant['displayLabel'] = Format::variantLabel($variant);
        $variant['serviceRecord'] = $service;
        return $variant;
    }

    /**
     * Ressourcen mit Wochenzeiten.
     * @param int[] $only nur diese uids (leer = alle)
     */
    public function resources(int $pid, array $only = []): array
    {
        $qb = $this->qb('tx_slotwise_resource');
        $qb->select('*')->from('tx_slotwise_resource')
            ->where($qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)))
            ->orderBy('sorting');
        if ($only !== []) {
            $qb->andWhere($qb->expr()->in('uid', $qb->createNamedParameter($only, Connection::PARAM_INT_ARRAY)));
        }
        $resources = $qb->executeQuery()->fetchAllAssociative();
        if ($resources === []) {
            return [];
        }
        $qb = $this->qb('tx_slotwise_hours');
        $hours = $qb->select('*')->from('tx_slotwise_hours')
            ->where($qb->expr()->in('resource', $qb->createNamedParameter(array_column($resources, 'uid'), Connection::PARAM_INT_ARRAY)))
            ->orderBy('weekday')->addOrderBy('start_time')->executeQuery()->fetchAllAssociative();
        foreach ($resources as &$resource) {
            $resource['hours'] = array_values(array_filter($hours, fn($h) => (int)$h['resource'] === (int)$resource['uid']));
        }
        return $resources;
    }

    /** Schließtage, die den Zeitraum berühren (Datumsangaben als Y-m-d) */
    public function closures(int $pid, string $from, string $to): array
    {
        $qb = $this->qb('tx_slotwise_closure');
        $rows = $qb->select('*')->from('tx_slotwise_closure')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
                $qb->expr()->lte('date_from', $qb->createNamedParameter($to)),
            )->executeQuery()->fetchAllAssociative();
        return array_values(array_filter($rows, fn($c) => ($c['date_to'] ?: $c['date_from']) >= $from));
    }

    /** Belegende Buchungen der Ressourcen im Zeitraum */
    public function activeBookings(array $resourceIds, int $from, int $to, int $exclude = 0): array
    {
        if ($resourceIds === []) {
            return [];
        }
        $qb = $this->qb('tx_slotwise_booking');
        $qb->select('uid', 'resource', 'start', 'end', 'buffer')->from('tx_slotwise_booking')
            ->where(
                $qb->expr()->in('resource', $qb->createNamedParameter($resourceIds, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->in('status', $qb->createNamedParameter(Status::ACTIVE, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->lt('start', $qb->createNamedParameter($to, Connection::PARAM_INT)),
                $qb->expr()->gt('end', $qb->createNamedParameter($from - 86400, Connection::PARAM_INT)),
            );
        if ($exclude > 0) {
            $qb->andWhere($qb->expr()->neq('uid', $qb->createNamedParameter($exclude, Connection::PARAM_INT)));
        }
        return $qb->executeQuery()->fetchAllAssociative();
    }

    /** Alle Buchungen eines Ordners im Zeitraum, für den Kalender im Backend */
    public function bookingsBetween(int $pid, int $from, int $to): array
    {
        $qb = $this->qb('tx_slotwise_booking');
        return $qb->select('*')->from('tx_slotwise_booking')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
                $qb->expr()->lt('start', $qb->createNamedParameter($to, Connection::PARAM_INT)),
                $qb->expr()->gt('end', $qb->createNamedParameter($from, Connection::PARAM_INT)),
            )->orderBy('start')->executeQuery()->fetchAllAssociative();
    }

    /** Offene Anfragen ab jetzt */
    public function openRequests(int $pid): array
    {
        $qb = $this->qb('tx_slotwise_booking');
        return $qb->select('*')->from('tx_slotwise_booking')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
                $qb->expr()->eq('status', $qb->createNamedParameter(Status::REQUESTED, Connection::PARAM_INT)),
                $qb->expr()->gt('end', $qb->createNamedParameter(time(), Connection::PARAM_INT)),
            )->orderBy('start')->executeQuery()->fetchAllAssociative();
    }

    /** Anzahl offener künftiger Termine (angefragt oder bestätigt) einer E-Mail-Adresse, für den Spamschutz */
    public function openBookingsByEmail(int $pid, string $email): int
    {
        $qb = $this->qb('tx_slotwise_booking');
        return (int)$qb->count('uid')->from('tx_slotwise_booking')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
                $qb->expr()->eq('email', $qb->createNamedParameter($email)),
                $qb->expr()->in('status', $qb->createNamedParameter(Status::ACTIVE, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->gt('end', $qb->createNamedParameter(time(), Connection::PARAM_INT)),
            )->executeQuery()->fetchOne();
    }

    public function insertBooking(array $data): int
    {
        $data['tstamp'] = $data['crdate'] = time();
        $connection = $this->pool->getConnectionForTable('tx_slotwise_booking');
        $connection->insert('tx_slotwise_booking', $data);
        return (int)$connection->lastInsertId();
    }

    public function updateBooking(int $uid, array $data): void
    {
        $data['tstamp'] = time();
        $this->pool->getConnectionForTable('tx_slotwise_booking')->update('tx_slotwise_booking', $data, ['uid' => $uid]);
    }

    public function bookingBy(string $field, string $token): ?array
    {
        if (strlen($token) < 20) {
            return null;
        }
        $qb = $this->qb('tx_slotwise_booking');
        $row = $qb->select('*')->from('tx_slotwise_booking')
            ->where($qb->expr()->eq($field, $qb->createNamedParameter($token)))
            ->executeQuery()->fetchAssociative();
        return $row ?: null;
    }

    public function row(string $table, int $uid): ?array
    {
        $qb = $this->pool->getQueryBuilderForTable($table);
        $qb->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $row = $qb->select('*')->from($table)
            ->where($qb->expr()->eq('uid', $qb->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()->fetchAssociative();
        return $row ?: null;
    }

    /** Sichtbare Seiten mit sichtbarem Buchungs-Plugin, nach uid sortiert */
    public function pluginPages(): array
    {
        $qb = $this->pool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll()->add(new DeletedRestriction());
        return array_map('intval', $qb->selectLiteral('DISTINCT c.pid')
            ->from('tt_content', 'c')
            ->join('c', 'pages', 'p', $qb->expr()->eq('p.uid', $qb->quoteIdentifier('c.pid')))
            ->where(
                $qb->expr()->eq('c.CType', $qb->createNamedParameter('slotwise_booking')),
                $qb->expr()->eq('c.hidden', 0),
                $qb->expr()->eq('p.hidden', 0),
                $qb->expr()->eq('p.deleted', 0),
                $qb->expr()->eq('c.sys_language_uid', 0),
            )
            ->orderBy('c.pid')->executeQuery()->fetchFirstColumn());
    }

    /** Vergangene Buchungen vor dem Stichtag endgültig löschen */
    public function deleteBookingsBefore(int $timestamp): int
    {
        $qb = $this->pool->getQueryBuilderForTable('tx_slotwise_booking');
        $qb->getRestrictions()->removeAll();
        return (int)$qb->delete('tx_slotwise_booking')
            ->where($qb->expr()->lt('end', $qb->createNamedParameter($timestamp, Connection::PARAM_INT)))
            ->executeStatement();
    }

    /** Sperrt die Buchung neuer Termine gegen gleichzeitige Anfragen (MySQL/MariaDB) */
    public function lock(): void
    {
        try {
            $this->pool->getConnectionForTable('tx_slotwise_booking')->executeQuery("SELECT GET_LOCK('tx_slotwise_booking', 10)");
        } catch (\Throwable) {
        }
    }

    public function unlock(): void
    {
        try {
            $this->pool->getConnectionForTable('tx_slotwise_booking')->executeQuery("SELECT RELEASE_LOCK('tx_slotwise_booking')");
        } catch (\Throwable) {
        }
    }

    private function qb(string $table): QueryBuilder
    {
        return $this->pool->getQueryBuilderForTable($table);
    }
}
