<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Enums;

/**
 * The three fuel grades this module reconciles per business day, each a
 * row on FuelVolumeEntryGrade. All three rows are always created
 * alongside the parent FuelVolumeEntry, zeroed if unused — see that
 * table's own migration docblock. Iterating self::cases() is the one
 * source the form panel, the index columns, and the calculator all read
 * from, so they can't drift apart — the same reasoning
 * Modules\Entry\Enums\Terminal already uses for its two card-transaction
 * panels.
 *
 * Deliberately its own enum, not a reuse of Modules\Entry\Enums\FuelGrade
 * (which has a fourth Midgrade case, for Daily Data's fuel *sales*
 * tracking) — this module must not reference Modules\Entry at all, and
 * this module's own case list was confirmed as regular/premium/diesel
 * only, no midgrade.
 */
enum FuelGrade: string
{
    case Regular = 'regular';
    case Premium = 'premium';
    case Diesel = 'diesel';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Premium => 'Premium',
            self::Diesel => 'Diesel',
        };
    }
}
