<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Repositories;

use Modules\FuelVolume\Contracts\FuelVolumeReader;
use Modules\FuelVolume\Models\FuelVolumeEntry;

final class FuelVolumeEntryReader implements FuelVolumeReader
{
    public function forStoreAndDate(int $storeId, string $businessDate): ?FuelVolumeEntry
    {
        // withoutGlobalScope('store') — BelongsToStore's own scope always
        // filters to CurrentStore, so an honest "by store" lookup (a
        // future multi-store report checking a store other than the
        // one currently active) needs to bypass it explicitly rather
        // than silently AND-ing two store_id filters together and
        // always coming back empty for any store but the current one.
        return FuelVolumeEntry::query()
            ->withoutGlobalScope('store')
            ->where('store_id', $storeId)
            ->where('business_date', $businessDate)
            ->with('grades')
            ->first();
    }
}
