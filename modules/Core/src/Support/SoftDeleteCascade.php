<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Models\Audit;

/**
 * Cascades a soft delete/restore to the relations a model names in its
 * $cascadeDeletes property — hooked from
 * Modules\Core\Concerns\SoftDeletes::bootSoftDeletes()'s `deleting`/
 * `restoring` events. See .claude/rules/soft-deletes.md.
 *
 * Each direction is a single, self-contained DB::transaction() rather than
 * splitting begin/commit across two independently-registered listeners
 * the way Modules\Core\Listeners\AuditEloquentEvents does for Financial-
 * tier writes — that split relies on wildcard-vs-exact-name listener
 * ordering that isn't safe to compound with a second, independent
 * begin/commit pair. Firing inside `deleting`/`restoring` (before the
 * parent's own row write) means a cascade failure aborts the parent's own
 * delete/restore too, not just the children. When the parent IS
 * Financial-tier, the audit listener's own transaction (opened at
 * `deleting`, closed at `deleted`) already wraps this entire cascade plus
 * the parent's row write, so that case gets full atomicity for free.
 */
final class SoftDeleteCascade
{
    public static function delete(EloquentModel $model): void
    {
        $relations = self::cascadeDeletes($model);

        if ($relations === []) {
            return;
        }

        DB::transaction(function () use ($model, $relations): void {
            foreach ($relations as $relationName) {
                $model->{$relationName}()->get()->each(
                    static fn (EloquentModel $child): ?bool => $child->delete()
                );
            }
        });
    }

    /**
     * Restores only children deleted in the SAME operation as the
     * parent — identified via the parent's own most recent `deleted`
     * audit row's correlation_id, never every trashed child. A child
     * deleted separately, in a different request/command, carries a
     * different correlation_id and is deliberately left alone.
     */
    public static function restore(EloquentModel $model): void
    {
        $relations = self::cascadeDeletes($model);

        if ($relations === []) {
            return;
        }

        $deletionCorrelationId = Audit::query()
            ->where('subject_type', $model::class)
            ->where('subject_id', $model->getKey())
            ->where('event', 'deleted')
            ->orderByDesc('id')
            ->value('correlation_id');

        if ($deletionCorrelationId === null) {
            return;
        }

        DB::transaction(function () use ($model, $relations, $deletionCorrelationId): void {
            foreach ($relations as $relationName) {
                $relation = $model->{$relationName}();
                $relatedModel = $relation->getRelated();
                $relatedClass = $relatedModel::class;

                $childIds = Audit::query()
                    ->where('subject_type', $relatedClass)
                    ->where('event', 'deleted')
                    ->where('correlation_id', $deletionCorrelationId)
                    ->pluck('subject_id');

                if ($childIds->isEmpty()) {
                    continue;
                }

                // Relation::__call() forwards onlyTrashed() (a Builder
                // macro registered by SoftDeletingScope::extend()) to the
                // relation's own underlying query builder.
                $relation->onlyTrashed()
                    ->whereIn($relatedModel->getKeyName(), $childIds)
                    ->get()
                    // Typed against Modules\Core\Contracts\SoftDeletable,
                    // not the base EloquentModel — restore() only exists
                    // on a model using Modules\Core\Concerns\SoftDeletes,
                    // and a $cascadeDeletes relation's related model type
                    // can't be known statically (resolved dynamically via
                    // $model->{$relationName}()), so this is what gives
                    // static analysis a real contract to check against.
                    ->each(static fn (SoftDeletable $child): bool => $child->restore());
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private static function cascadeDeletes(EloquentModel $model): array
    {
        return method_exists($model, 'getCascadeDeletes') ? $model->getCascadeDeletes() : [];
    }
}
