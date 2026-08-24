<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * The two card terminals a store reconciles per business day. Both rows
 * are always created alongside a DailyEntry, zeroed if unused — see
 * DailyEntryCardTransaction. Iterating self::cases() is the one source
 * both card-transaction form panels and any future report read from, so
 * the two panels can't drift apart.
 */
enum Terminal: string
{
    case Pos = 'pos';
    case Afd = 'afd';

    public function label(): string
    {
        return match ($this) {
            self::Pos => 'POS',
            self::Afd => 'AFD',
        };
    }
}
