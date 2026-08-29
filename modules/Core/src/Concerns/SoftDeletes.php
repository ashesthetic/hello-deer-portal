<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\SoftDeletes as BaseSoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Core\Support\AuditActor;
use Modules\Core\Support\DeletedRecordsVisibility;
use Modules\Core\Support\DeletionReasonContext;
use Modules\Core\Support\SoftDeleteCascade;
use Modules\Core\Support\TransactionSafetyNet;

/**
 * Thin wrapper around Illuminate's own SoftDeletes — same trait name, same
 * import-site shape (`use SoftDeletes;`), so call sites barely change.
 * Adds three things Laravel's own trait can't:
 *
 *  1. deleted_by, populated from the same actor-resolution chain
 *     Modules\Core\Models\Audit::write() already uses. runSoftDelete()/
 *     restore() are FULLY reimplemented, not delegated to the composed
 *     trait, because Illuminate's runSoftDelete() issues its own raw
 *     query-builder update() that does not flush other dirty
 *     attributes — merely setting $this->deleted_by in a `deleting`
 *     listener would silently never persist.
 *  2. $cascadeDeletes — see Modules\Core\Support\SoftDeleteCascade.
 *  3. deleteWithReason() — the sanctioned way to delete a Financial-tier
 *     model, see Modules\Core\Listeners\AuditEloquentEvents.
 *
 * Deliberate, reviewed replacement for the `Illuminate\Database\Eloquent\
 * SoftDeletes` reference in .claude/rules/modules.md — see
 * .claude/rules/soft-deletes.md.
 *
 * KEEP IN SYNC with Illuminate\Database\Eloquent\SoftDeletes if a future
 * Laravel upgrade changes runSoftDelete()/restore()/bootSoftDeletes() —
 * there is no "parent" to call from a trait overriding a trait it itself
 * composes (PHP trait-precedence rule: this trait's own method
 * definitions silently win over BaseSoftDeletes's, no insteadof/as
 * needed), so this is a deliberate, total reimplementation of those three
 * methods, not a partial patch.
 */
trait SoftDeletes
{
    use BaseSoftDeletes;

    public static function bootSoftDeletes(): void
    {
        static::addGlobalScope(new SoftDeletingScope);

        static::deleting(static function (EloquentModel $model): void {
            SoftDeleteCascade::delete($model);
        });

        static::restoring(static function (EloquentModel $model): void {
            SoftDeleteCascade::restore($model);
        });
    }

    /**
     * Same shape as Illuminate\Database\Eloquent\SoftDeletes::
     * runSoftDelete(), with deleted_by added into the same update
     * statement as deleted_at so both are set atomically.
     */
    protected function runSoftDelete(): void
    {
        $query = $this->newModelQuery()->whereKey($this->getKeyForSaveQuery());
        $time = $this->freshTimestamp();

        $columns = [$this->getDeletedAtColumn() => $this->fromDateTime($time)];
        $this->{$this->getDeletedAtColumn()} = $time;

        if ($this->usesTimestamps() && ! is_null($this->getUpdatedAtColumn())) {
            $this->{$this->getUpdatedAtColumn()} = $time;
            $columns[$this->getUpdatedAtColumn()] = $this->fromDateTime($time);
        }

        $deletedBy = app(AuditActor::class)->current()['user_id'];
        $this->{$this->getDeletedByColumn()} = $deletedBy;
        $columns[$this->getDeletedByColumn()] = $deletedBy;

        $query->update($columns);

        $this->syncOriginalAttributes(array_keys($columns));
        $this->fireModelEvent('trashed', false);
    }

    /**
     * Same shape as Illuminate's own delete(), wrapped in
     * TransactionSafetyNet — see that class's own docblock and
     * Modules\Core\Models\Model::save()'s. delete() isn't overridden
     * anywhere else in this hierarchy (runSoftDelete() above is what
     * Illuminate\Database\Eloquent\Model::delete() calls internally
     * for a soft-deletable model), so this is the one place to catch
     * a delete that fails partway through the audit listener's
     * Financial-tier transaction wrapping.
     */
    public function delete(): ?bool
    {
        return TransactionSafetyNet::guard(fn (): ?bool => parent::delete());
    }

    /**
     * Same shape as Illuminate's own restore(), with deleted_by nulled
     * alongside deleted_at, wrapped in TransactionSafetyNet for the
     * same reason delete() above is — restore()'s own internal save()
     * call is independently guarded too (Model::save()), so this outer
     * guard only ever has its own 'restoring'-opened level left to
     * clean up if something fails before save() is even reached.
     */
    public function restore(): bool
    {
        return TransactionSafetyNet::guard(function (): bool {
            if ($this->fireModelEvent('restoring') === false) {
                return false;
            }

            $this->{$this->getDeletedAtColumn()} = null;
            $this->{$this->getDeletedByColumn()} = null;
            $this->exists = true;

            $result = $this->save();

            if ($result) {
                $this->fireModelEvent('restored', false);
            }

            return $result;
        });
    }

    /**
     * The one sanctioned way to delete a Financial-tier model — a bare
     * ->delete() on one throws MissingDeletionReasonException (see
     * Modules\Core\Listeners\AuditEloquentEvents). See
     * .claude/rules/soft-deletes.md.
     */
    public function deleteWithReason(string $reason): ?bool
    {
        return app(DeletionReasonContext::class)->withReason($reason, fn (): ?bool => $this->delete());
    }

    public function getDeletedByColumn(): string
    {
        return 'deleted_by';
    }

    public function getQualifiedDeletedByColumn(): string
    {
        return $this->qualifyColumn($this->getDeletedByColumn());
    }

    /**
     * Deliberately not a property declared on this trait itself: PHP
     * forbids a using class from overriding a trait property's default
     * value (only an identical default is allowed — a genuine PHP
     * restriction on trait composition, not an oversight here), and
     * every model wanting actual cascade relations needs to set its own
     * non-empty default. A model opts in with:
     *
     *     protected array $cascadeDeletes = ['lineItems'];
     *
     * @return array<int, string>
     */
    public function getCascadeDeletes(): array
    {
        return property_exists($this, 'cascadeDeletes') ? $this->cascadeDeletes : [];
    }

    /**
     * The visibility flag's ONLY touchpoint — an explicit, opt-in local
     * scope a controller calls by name on a specific list/detail query
     * (Model::query()->withDeletedIfRequested()). Never a global scope
     * removal, so a query that never calls this is mechanically
     * unaffected by the flag — see Modules\Core\Support\
     * DeletedRecordsVisibility and .claude/rules/soft-deletes.md.
     *
     * ->withoutGlobalScope(SoftDeletingScope::class), not ->withTrashed()
     * — functionally identical (that's literally what withTrashed()'s
     * own macro body does), but a real declared Builder method rather
     * than a macro registered at runtime, which static analysis can't
     * see.
     */
    public function scopeWithDeletedIfRequested(Builder $query): Builder
    {
        return app(DeletedRecordsVisibility::class)->isActive()
            ? $query->withoutGlobalScope(SoftDeletingScope::class)
            : $query;
    }
}
