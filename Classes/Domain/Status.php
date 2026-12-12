<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

final class Status
{
    public const REQUESTED = 0;
    public const CONFIRMED = 1;
    public const DECLINED = 2;
    public const CANCELLED = 3;

    /** Statuses that occupy a time slot */
    public const ACTIVE = [self::REQUESTED, self::CONFIRMED];

    public static function label(int $status): string
    {
        return L10n::t('status.' . (in_array($status, [self::CONFIRMED, self::DECLINED, self::CANCELLED], true) ? $status : self::REQUESTED));
    }
}
