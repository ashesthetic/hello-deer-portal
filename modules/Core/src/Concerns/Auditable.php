<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Modules\Core\Models\Audit;

/**
 * Every financial record uses this trait for a field-level, append-only
 * audit trail — who changed what, when, from what to what. Writes raw
 * (pre-cast) attribute values, so a Money-cast column is recorded as its
 * true integer cents, not a formatted string. See
 * docs/adr/0003-money-and-audit-trail.md.
 *
 * The actual writing lives in Audit::record() rather than a method on
 * this trait — it only ever needs a plain Eloquent Model, which keeps
 * these event closures free of the "self inside a trait" typing problem
 * PHP's intersection types can't express.
 */
trait Auditable
{
    private const IGNORED_KEYS = ['created_at', 'updated_at', 'deleted_at'];

    public static function bootAuditable(): void
    {
        static::created(static function (Model $model): void {
            Audit::record($model, 'created', [], Arr::except($model->getAttributes(), self::IGNORED_KEYS));
        });

        static::updated(static function (Model $model): void {
            $changedKeys = array_diff(array_keys($model->getChanges()), self::IGNORED_KEYS);

            if ($changedKeys === []) {
                return;
            }

            $old = [];
            $new = [];

            foreach ($changedKeys as $key) {
                $old[$key] = $model->getOriginal($key);
                $new[$key] = $model->getAttribute($key);
            }

            Audit::record($model, 'updated', $old, $new);
        });

        static::deleted(static function (Model $model): void {
            Audit::record($model, 'deleted', Arr::except($model->getAttributes(), self::IGNORED_KEYS), []);
        });
    }

    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'auditable');
    }
}
