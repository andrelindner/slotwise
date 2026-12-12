<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

final class Status
{
    public const REQUESTED = 0;
    public const CONFIRMED = 1;
    public const DECLINED = 2;
    public const CANCELLED = 3;

    /** Status, die eine Zeit belegen */
    public const ACTIVE = [self::REQUESTED, self::CONFIRMED];

    public static function label(int $status): string
    {
        return match ($status) {
            self::CONFIRMED => 'bestätigt',
            self::DECLINED => 'abgesagt',
            self::CANCELLED => 'storniert',
            default => 'angefragt',
        };
    }
}
