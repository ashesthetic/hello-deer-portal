<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Services\BusinessDayResolver;

/**
 * Auto-populates a `business_date` column on create, from
 * BusinessDayResolver::today() (i.e. the business day for the actual
 * moment of creation) — never from bare Carbon, and never from the row's
 * insert timestamp directly. An explicitly pre-set business_date (e.g. a
 * backdated manual entry) is never clobbered.
 *
 * Only shift/financial tables need this — pair it with
 * Modules\Core\Casts\BusinessDateCast on the model's own `casts()`
 * array (this trait does not apply the cast itself, the same way
 * BelongsToStore doesn't imply MoneyCast). See .claude/rules/datetime.md
 * and .claude/rules/migrations.md.
 */
trait HasBusinessDate
{
    public static function bootHasBusinessDate(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('business_date'))) {
                // ->label() (a plain 'Y-m-d' string), not the BusinessDay
                // object itself: Eloquent caches whatever object a custom
                // cast is *set* with and returns that same instance on the
                // next get() without re-running the cast — setting a
                // BusinessDay here would mean $model->business_date reads
                // back as a BusinessDay, not the CarbonImmutable
                // BusinessDateCast::get() actually produces, until the
                // model is refreshed from the database.
                $model->setAttribute('business_date', app(BusinessDayResolver::class)->today()->label());
            }
        });
    }
}
