<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Contracts\CurrentStore;

/**
 * Every business-data model across every module uses this trait — multi-
 * store readiness from day one, per docs/adr/0001-module-boundaries.md.
 * It auto-scopes all queries to the current store and auto-fills
 * store_id on create; no module ever writes its own store filtering.
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $builder): void {
            $builder->where($builder->getModel()->getTable().'.store_id', app(CurrentStore::class)->id());
        });

        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('store_id'))) {
                $model->setAttribute('store_id', app(CurrentStore::class)->id());
            }
        });
    }
}
