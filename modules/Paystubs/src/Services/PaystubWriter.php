<?php

declare(strict_types=1);

namespace Modules\Paystubs\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Paystubs\Models\Paystub;

/**
 * The only place a Paystub row is ever actually written. Both entry
 * points wrap their writes in DB::transaction() (Phase 4 brief) —
 * paystubs_employee_period_unique (this table's own migration) is the
 * concurrency backstop against two admins generating the same pay date
 * at once: a losing concurrent write's INSERT fails on that constraint
 * and its whole transaction rolls back, rather than silently
 * duplicating a paystub. This mirrors
 * Modules\WorkHours\Services\WorkHoursPushService::apply()'s own
 * DB::transaction() wrapping — the reference precedent for a
 * preview/confirm write in this codebase.
 */
final class PaystubWriter extends Service
{
    /**
     * First-time generation. $attributes is exactly Paystub's own
     * $fillable shape; $hourSources is a list of
     * PaystubHourSource::$fillable-shaped arrays (minus paystub_id/
     * store_id, both set here from the parent).
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $hourSources
     */
    public function write(array $attributes, array $hourSources = []): Paystub
    {
        return DB::transaction(function () use ($attributes, $hourSources): Paystub {
            $paystub = Paystub::create($attributes);

            foreach ($hourSources as $source) {
                $paystub->hourSources()->create([
                    ...$source,
                    'store_id' => $paystub->store_id,
                ]);
            }

            return $paystub;
        });
    }

    /**
     * Void-and-reissue (docs/payroll/phase-1-plan.md decision 3): both
     * halves happen in one transaction, so a failure partway (the
     * replacement's own uniqueness check, e.g., if $attributes wasn't
     * built from the now-freed slot correctly) rolls back the void too
     * — an admin never ends up with neither the original nor a
     * replacement.
     *
     * @param  array<string, mixed>  $attributes  must include 'reissue_of_paystub_id' => $original->id
     * @param  list<array<string, mixed>>  $hourSources
     */
    public function reissue(Paystub $original, string $voidReason, array $attributes, array $hourSources = []): Paystub
    {
        return DB::transaction(function () use ($original, $voidReason, $attributes, $hourSources): Paystub {
            $original->deleteWithReason($voidReason);

            return $this->write($attributes, $hourSources);
        });
    }
}
