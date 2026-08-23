<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Core\Models\Audit;
use Modules\Core\Support\AuditAttributeResolver;
use Modules\Core\Support\AuditSubjectLabel;

/**
 * `attach()`/`detach()`/`sync()` on a BelongsToMany perform a raw pivot-
 * table query — genuinely no Eloquent model events fire for them in this
 * Laravel version (confirmed: no PivotAttached/PivotDetached/PivotSynced
 * event classes exist), so the global audit listener can never see a
 * pivot change on its own. Unfixable the way bulk ->update()/->delete()
 * are (see .claude/rules/auditing.md) — `scripts/check-conventions.sh`
 * bans the raw calls; a model that needs a many-to-many change audited
 * uses this trait's wrappers instead:
 *
 *     $this->auditedAttach($this->tags(), $tagIds);
 *     $this->auditedDetach($this->tags(), $tagId);
 *     $this->auditedSync($this->tags(), $tagIds);
 *
 * Each writes one audit row against $this (the parent), tiered the same
 * as the parent model's own #[Audited] classification.
 */
trait AuditsPivotChanges
{
    /**
     * @param  array<int|string, mixed>|int|string  $ids
     * @param  array<string, mixed>  $attributes
     */
    public function auditedAttach(BelongsToMany $relation, array|int|string $ids, array $attributes = []): void
    {
        $relation->attach($ids, $attributes);
        $this->recordPivotAudit($relation, 'pivot_attached', $ids);
    }

    /**
     * @param  array<int|string, mixed>|int|string|null  $ids
     */
    public function auditedDetach(BelongsToMany $relation, array|int|string|null $ids = null): void
    {
        $relation->detach($ids);
        $this->recordPivotAudit($relation, 'pivot_detached', $ids);
    }

    /**
     * @param  array<int|string, mixed>  $ids
     */
    public function auditedSync(BelongsToMany $relation, array $ids): void
    {
        $relation->sync($ids);
        $this->recordPivotAudit($relation, 'pivot_synced', $ids);
    }

    /**
     * @param  array<int|string, mixed>|int|string|null  $ids
     */
    private function recordPivotAudit(BelongsToMany $relation, string $event, array|int|string|null $ids): void
    {
        $classification = AuditAttributeResolver::classify(static::class);

        if (! $classification->isAudited()) {
            return;
        }

        Audit::write([
            'subject_type' => static::class,
            'subject_id' => $this->getKey(),
            'subject_label' => AuditSubjectLabel::for($this),
            'tier' => $classification->tier,
            'event' => $event,
            'store_id' => $this->getAttribute('store_id'),
            'changes' => $classification->tier->capturesFieldDiffs() ? [
                'related' => $relation->getRelated()::class,
                'ids' => array_values((array) $ids),
            ] : null,
        ]);
    }
}
