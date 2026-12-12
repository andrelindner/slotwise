<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

/**
 * Datums- und Zeitangaben auf Deutsch, unabhängig von Server-Locale und intl.
 */
final class Format
{
    private const WEEKDAYS = [1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
    private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function longDate(\DateTimeInterface $d): string
    {
        return self::WEEKDAYS[(int)$d->format('N')] . ', ' . $d->format('j') . '. ' . self::MONTHS[(int)$d->format('n')] . ' ' . $d->format('Y');
    }

    public static function shortWeekday(\DateTimeInterface $d): string
    {
        return mb_substr(self::WEEKDAYS[(int)$d->format('N')], 0, 2);
    }

    /** „Mo, 07.12.2026“ für das Backend */
    public static function numericDate(\DateTimeInterface $d): string
    {
        return self::shortWeekday($d) . ', ' . $d->format('d.m.Y');
    }

    public static function time(\DateTimeInterface $d): string
    {
        return $d->format('G:i');
    }

    public static function variantLabel(array $variant): string
    {
        return trim((string)($variant['label'] ?? '')) ?: ((int)$variant['duration'] . ' Min.');
    }

    /**
     * Anzeigedaten einer Buchung für Seiten und E-Mails.
     */
    public static function booking(array $b, \DateTimeZone $tz, string $resourceTitle = ''): array
    {
        $start = (new \DateTimeImmutable('@' . (int)$b['start']))->setTimezone($tz);
        $end = (new \DateTimeImmutable('@' . (int)$b['end']))->setTimezone($tz);
        return [
            'uid' => (int)$b['uid'],
            'service' => (string)$b['service_title'],
            'date' => self::longDate($start),
            'time' => self::time($start) . '–' . self::time($end) . ' Uhr',
            'start' => self::time($start),
            'resource' => $resourceTitle,
            'name' => (string)$b['name'],
            'email' => (string)$b['email'],
            'phone' => (string)$b['phone'],
            'note' => (string)($b['note'] ?? ''),
            'status' => (int)$b['status'],
            'statusLabel' => Status::label((int)$b['status']),
        ];
    }
}
