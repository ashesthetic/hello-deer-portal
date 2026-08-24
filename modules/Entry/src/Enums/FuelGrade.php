<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * The four fuel grades a store reconciles per business day, each a row
 * on DailyEntryFuelSale. All four rows are always created alongside the
 * parent DailyEntry, zeroed if unused — see that table's own migration
 * docblock. Iterating self::cases() is the one source both the form
 * panel and any future report read from, so they can't drift apart, the
 * same reasoning Terminal already uses for the two card-transaction
 * panels.
 */
enum FuelGrade: string
{
    case Regular = 'regular';
    case Midgrade = 'midgrade';
    case Premium = 'premium';
    case Diesel = 'diesel';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular (87)',
            self::Midgrade => 'Midgrade/Sup Plus (91)',
            self::Premium => 'Premium/Plus (94)',
            self::Diesel => 'Diesel',
        };
    }
}
