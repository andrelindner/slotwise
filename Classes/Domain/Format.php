<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

/**
 * Dates and times from the language labels, independent of server locale and intl.
 */
final class Format
{
    /** Weekday name, 1 = Monday … 7 = Sunday */
    public static function weekday(int $day): string
    {
        return L10n::t('weekday.' . $day);
    }

    /** Short weekday name, 1 = Monday … 7 = Sunday */
    public static function shortDay(int $day): string
    {
        return L10n::t('weekday.short.' . $day);
    }

    /** "Montag, 7. Dezember 2026" / "Monday, December 7, 2026" */
    public static function longDate(\DateTimeInterface $d): string
    {
        return L10n::t('format.longDate', self::weekday((int)$d->format('N')), $d->format('j'), L10n::t('month.' . $d->format('n')), $d->format('Y'));
    }

    public static function shortWeekday(\DateTimeInterface $d): string
    {
        return self::shortDay((int)$d->format('N'));
    }

    /** "Mo, 07.12.2026" for the backend */
    public static function numericDate(\DateTimeInterface $d): string
    {
        return self::shortWeekday($d) . ', ' . $d->format(L10n::t('format.numericDate'));
    }

    /** A time with its unit, "14:00 Uhr" */
    public static function clock(string $time): string
    {
        return L10n::t('format.time', $time);
    }

    /** "60 Min." */
    public static function minutes(int|string $minutes): string
    {
        return L10n::t('format.minutes', (string)$minutes);
    }

    public static function time(\DateTimeInterface $d): string
    {
        return $d->format('G:i');
    }

    public static function variantLabel(array $variant): string
    {
        return trim((string)($variant['label'] ?? '')) ?: self::minutes((int)$variant['duration']);
    }

    /**
     * Display data of a booking for pages and e-mails.
     */
    public static function booking(array $b, \DateTimeZone $tz, string $resourceTitle = ''): array
    {
        $start = (new \DateTimeImmutable('@' . (int)$b['start']))->setTimezone($tz);
        $end = (new \DateTimeImmutable('@' . (int)$b['end']))->setTimezone($tz);
        return [
            'uid' => (int)$b['uid'],
            'service' => (string)$b['service_title'],
            'date' => self::longDate($start),
            'time' => self::clock(self::time($start) . '–' . self::time($end)),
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
