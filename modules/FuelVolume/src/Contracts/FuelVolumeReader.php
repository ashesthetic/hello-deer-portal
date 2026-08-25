<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Contracts;

use Modules\FuelVolume\Models\FuelVolumeEntry;

/**
 * The published seam for reading a fuel volume entry — Daily Data (and
 * any future report) depends on this, never on
 * Modules\FuelVolume\Models\FuelVolumeEntry directly, per
 * docs/adr/0001-module-boundaries.md. This module must not gain a
 * reverse dependency on Modules\Entry to make that link work — the
 * consuming module owns the call site.
 */
interface FuelVolumeReader
{
    /**
     * The fuel volume entry for a given store on a given business date,
     * with its grade rows eager-loaded, or null if none has been
     * entered yet (or the only one has been soft-deleted) — the routine
     * case for a store checking Fuel Volume before it's been filled in
     * for the day, never an exception.
     */
    public function forStoreAndDate(int $storeId, string $businessDate): ?FuelVolumeEntry;
}
