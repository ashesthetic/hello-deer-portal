<?php

declare(strict_types=1);

namespace Modules\Core\Listeners;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Exceptions\MissingDeletionReasonException;
use Modules\Core\Models\Audit;
use Modules\Core\Support\AuditAttributeResolver;
use Modules\Core\Support\AuditRedactor;
use Modules\Core\Support\AuditSubjectLabel;
use Modules\Core\Support\DeletionReasonContext;

/**
 * The auditing system's one entry point: a global wildcard Eloquent
 * listener (registered as Event::listen('eloquent.*', self::class) in
 * CoreServiceProvider) that catches every model's create/update/delete/
 * restore/force-delete, present and future — no per-model trait to
 * remember. See .claude/rules/auditing.md.
 *
 * Middleware/console/queue listeners can't see this: they're the HTTP/
 * process layer and never know which attributes changed. Only an
 * Eloquent-event listener sees the model itself, which is why this isn't
 * middleware (see the design note in .claude/rules/auditing.md).
 */
final class AuditEloquentEvents
{
    /**
     * @param  array<int, mixed>  $payload
     */
    public function handle(string $eventName, array $payload): void
    {
        if (Audit::isDisabled() || ! str_starts_with($eventName, 'eloquent.')) {
            return;
        }

        $model = $payload[0] ?? null;

        // Never audit the audit trail itself — this guard is defense in
        // depth on top of Audit's own #[NotAudited] attribute, which
        // AuditAttributeResolver already honours below; a wildcard
        // listener is exactly the kind of thing that must never rely on
        // a single layer to prevent an infinite loop.
        if (! $model instanceof EloquentModel || $model instanceof Audit) {
            return;
        }

        $event = Str::before(Str::after($eventName, 'eloquent.'), ':');

        $classification = AuditAttributeResolver::classify($model::class);

        if (! $classification->isAudited()) {
            return;
        }

        $tier = $classification->tier;

        match ($event) {
            'saving' => $this->beginTransactionIfFinancial($tier),
            'created' => $this->recordCreated($model, $tier),
            'updated' => $this->recordUpdated($model, $tier),
            'saved' => $this->commitTransactionIfFinancial($tier),
            'deleting' => $this->guardDeletionReasonThenBeginTransaction($model, $tier),
            'deleted' => $this->recordDeleted($model, $tier),
            'restoring' => $this->beginTransactionIfFinancial($tier),
            'restored' => $this->recordRestored($model, $tier),
            'forceDeleting' => $this->beginTransactionIfFinancial($tier),
            'forceDeleted' => $this->recordForceDeleted($model, $tier),
            default => null,
        };
    }

    /**
     * Doesn't commit here — 'saving' opened the transaction (if
     * Financial), and Eloquent always fires 'saved' immediately after
     * 'created'/'updated', which is what closes it (see the 'saved' arm
     * in handle()). Committing in both places double-commits: the
     * second call would release/commit a transaction level that isn't
     * ours, desyncing the connection's nesting depth from whatever the
     * caller's own ambient transaction expects.
     */
    private function recordCreated(EloquentModel $model, AuditTier $tier): void
    {
        $this->write($model, $tier, 'created', $tier->capturesFieldDiffs()
            ? $this->createDiff($model)
            : null);
    }

    private function recordUpdated(EloquentModel $model, AuditTier $tier): void
    {
        $diff = $tier->capturesFieldDiffs() ? $this->updateDiff($model) : null;

        // Empty diffs write nothing — Eloquent fires `updated` on saves
        // that changed nothing meaningful (e.g. a restore()'s internal
        // save() touching only the excluded deleted_at/updated_at
        // columns). 'saved' still fires and still closes the
        // transaction either way; nothing to do here in that case.
        if ($tier->capturesFieldDiffs() && $diff === null) {
            return;
        }

        $this->write($model, $tier, 'updated', $diff);
    }

    private function recordDeleted(EloquentModel $model, AuditTier $tier): void
    {
        $this->write($model, $tier, 'deleted', $tier->capturesFieldDiffs()
            ? $this->removedFieldsDiff($model)
            : null);

        $this->commitTransactionIfFinancial($tier);
    }

    private function recordRestored(EloquentModel $model, AuditTier $tier): void
    {
        // Nothing meaningful to diff — the record becoming visible again
        // *is* the event; the removed-fields-style diff used for
        // deleted/forceDeleted would read backwards here.
        $this->write($model, $tier, 'restored', null);
        $this->commitTransactionIfFinancial($tier);
    }

    private function recordForceDeleted(EloquentModel $model, AuditTier $tier): void
    {
        $this->write($model, $tier, 'force_deleted', $tier->capturesFieldDiffs()
            ? $this->removedFieldsDiff($model)
            : null);

        $this->commitTransactionIfFinancial($tier);
    }

    /**
     * @return array<string, array{old: mixed, new: mixed}>|null
     */
    private function createDiff(EloquentModel $model): ?array
    {
        $diff = [];

        foreach ($model->getAttributes() as $key => $value) {
            if (AuditRedactor::isExcluded($model::class, $key)) {
                continue;
            }

            $diff[$key] = [
                'old' => null,
                'new' => AuditRedactor::redact($model::class, $key, $value),
            ];
        }

        return $diff === [] ? null : $diff;
    }

    /**
     * @return array<string, array{old: mixed, new: mixed}>|null
     */
    private function updateDiff(EloquentModel $model): ?array
    {
        $changedKeys = array_filter(
            array_keys($model->getChanges()),
            static fn (string $key): bool => ! AuditRedactor::isExcluded($model::class, $key),
        );

        if ($changedKeys === []) {
            return null;
        }

        $diff = [];

        foreach ($changedKeys as $key) {
            // Raw, pre-cast values — getOriginal()/getAttribute() apply
            // casts (a MoneyCast column would come back as a Money
            // instance), and render-time value resolution needs the true
            // stored scalar to format correctly, matching the money
            // non-negotiable ("store cents, format on display").
            $old = $model->getRawOriginal($key);
            $new = $model->getAttributes()[$key] ?? null;

            $diff[$key] = [
                'old' => AuditRedactor::redact($model::class, $key, $old),
                'new' => AuditRedactor::redact($model::class, $key, $new),
            ];
        }

        return $diff;
    }

    /**
     * Every current (raw) attribute, framed as "this field's value went
     * away" — used for deleted/forceDeleted, where showing what a
     * record looked like right before it disappeared is exactly what a
     * manager reviewing history wants. Still a per-field diff, not a
     * full un-diffed snapshot — see Audit::snapshot() for the latter,
     * reserved for settlement locking.
     *
     * @return array<string, array{old: mixed, new: mixed}>|null
     */
    private function removedFieldsDiff(EloquentModel $model): ?array
    {
        $diff = [];

        foreach ($model->getAttributes() as $key => $value) {
            if (AuditRedactor::isExcluded($model::class, $key)) {
                continue;
            }

            $diff[$key] = [
                'old' => AuditRedactor::redact($model::class, $key, $value),
                'new' => null,
            ];
        }

        return $diff === [] ? null : $diff;
    }

    /**
     * @param  array<string, array{old: mixed, new: mixed}>|null  $changes
     */
    private function write(EloquentModel $model, AuditTier $tier, string $event, ?array $changes): void
    {
        Audit::write([
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'subject_label' => AuditSubjectLabel::for($model),
            'tier' => $tier,
            'event' => $event,
            'store_id' => $model->getAttribute('store_id'),
            'changes' => $changes,
            'reason' => app(DeletionReasonContext::class)->current(),
        ]);
    }

    /**
     * A Financial-tier model requires a reason on delete — see
     * .claude/rules/soft-deletes.md. Use ->deleteWithReason($reason)
     * (Modules\Core\Concerns\SoftDeletes) rather than a bare ->delete();
     * this also catches the still-banned force-delete path, since
     * `deleting` fires before either.
     */
    private function guardDeletionReasonThenBeginTransaction(EloquentModel $model, AuditTier $tier): void
    {
        if ($tier === AuditTier::Financial && app(DeletionReasonContext::class)->current() === null) {
            throw new MissingDeletionReasonException(
                $model::class.' is Financial-tier — deleting it requires a reason. Use ->deleteWithReason($reason).'
            );
        }

        $this->beginTransactionIfFinancial($tier);
    }

    private function beginTransactionIfFinancial(AuditTier $tier): void
    {
        if ($tier->isTransactional()) {
            DB::beginTransaction();
        }
    }

    private function commitTransactionIfFinancial(AuditTier $tier): void
    {
        if ($tier->isTransactional()) {
            DB::commit();
        }
    }
}
