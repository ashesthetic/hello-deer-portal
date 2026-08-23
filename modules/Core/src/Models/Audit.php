<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Closure;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Modules\Core\Attributes\NotAudited;
use Modules\Core\Attributes\NotSoftDeleted;
use Modules\Core\Contracts\Settleable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Exceptions\AuditImmutableException;
use Modules\Core\Support\AuditActor;
use Modules\Core\Support\AuditSource;
use Modules\Core\Support\AuditSubjectLabel;
use Modules\Core\Support\CorrelationId;
use RuntimeException;

/**
 * Append-only audit trail row — one polymorphic table for the whole app,
 * written by Modules\Core\Listeners\AuditEloquentEvents (every model,
 * automatically, no per-model trait) and by self::snapshot() (settlement
 * snapshots). Never update or delete these outside a documented
 * data-retention policy (see audit:purge-reference for the one sanctioned
 * bulk-delete exception, Reference-tier rows past their retention
 * window). See docs/adr/0003-money-and-audit-trail.md and
 * .claude/rules/auditing.md.
 *
 * @property int $id
 * @property string $correlation_id
 * @property class-string $subject_type
 * @property int $subject_id
 * @property string $subject_label
 * @property AuditTier $tier
 * @property string $event
 * @property string $source
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string|null $user_role
 * @property int|null $store_id
 * @property array<string, mixed>|null $changes
 * @property string|null $reason
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
#[NotAudited('Audit is the audit trail — auditing it would recurse forever.')]
#[NotSoftDeleted('Append-only audit trail — booted() already throws on update/delete, so it can never be soft-deleted either.')]
final class Audit extends Model
{
    const UPDATED_AT = null;

    private static bool $disabled = false;

    protected $fillable = [
        'correlation_id',
        'subject_type',
        'subject_id',
        'subject_label',
        'tier',
        'event',
        'source',
        'user_id',
        'user_name',
        'user_role',
        'store_id',
        'changes',
        'reason',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'tier' => AuditTier::class,
            'changes' => 'json',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new AuditImmutableException('Audit rows are append-only — they cannot be updated.');
        });

        self::deleting(static function (): never {
            throw new AuditImmutableException('Audit rows are append-only — they cannot be deleted.');
        });
    }

    /**
     * Runs $callback with auditing suppressed — for seeders and similar
     * bulk-setup code that shouldn't leave a trail. Scoped, not a global
     * environment off-switch: the day auditing is left disabled in
     * production is the day the trail has a gap, so there is
     * deliberately no config flag for this, only this call-scoped helper.
     * Nests correctly (restores the previous state, not always false).
     */
    public static function disableFor(Closure $callback): mixed
    {
        $previous = self::$disabled;
        self::$disabled = true;

        try {
            return $callback();
        } finally {
            self::$disabled = $previous;
        }
    }

    public static function isDisabled(): bool
    {
        return self::$disabled;
    }

    /**
     * The write path every audit row goes through — the eloquent.*
     * listener for ordinary create/update/delete/restore/force-delete
     * events, self::snapshot() for settlement snapshots. Takes a flat
     * attribute array so it stays agnostic of *why* it's being written;
     * correlation_id/source/user_id/user_name/user_role/ip_address/
     * user_agent are filled in from the current request/process context
     * for any key the caller didn't already supply. Returns null only
     * when Audit::disableFor() is active.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function write(array $attributes): ?self
    {
        if (self::$disabled) {
            return null;
        }

        $actor = app(AuditActor::class)->current();

        $attributes += [
            'correlation_id' => app(CorrelationId::class)->get(),
            'source' => app(AuditSource::class)->get(),
            'user_id' => $actor['user_id'],
            'user_name' => $actor['user_name'],
            'user_role' => $actor['user_role'],
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'changes' => null,
        ];

        if ($attributes['tier'] instanceof AuditTier) {
            $attributes['tier'] = $attributes['tier']->value;
        }

        return self::query()->create($attributes);
    }

    /**
     * A full, immutable snapshot of $model's current (raw) attribute set
     * — for records that get locked or settled, alongside the ordinary
     * diff rows the lock-write itself already produces. Always Financial
     * tier, regardless of the model's own declared tier. $label defaults
     * to $model->settlementSnapshotLabel() when it implements
     * Modules\Core\Contracts\Settleable.
     */
    public static function snapshot(EloquentModel $model, ?string $label = null): self
    {
        $event = $label ?? ($model instanceof Settleable ? $model->settlementSnapshotLabel() : null);

        if ($event === null) {
            throw new InvalidArgumentException(
                'Audit::snapshot() needs a $label unless the model implements Settleable.'
            );
        }

        $row = self::write([
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'subject_label' => AuditSubjectLabel::for($model),
            'tier' => AuditTier::Financial,
            'event' => $event,
            'store_id' => $model->getAttribute('store_id'),
            'changes' => ['snapshot' => $model->getAttributes()],
        ]);

        if ($row === null) {
            // write() only returns null when Audit::disableFor() is
            // active — a settlement snapshot is exactly the record that
            // must never silently vanish, so this surfaces loudly rather
            // than returning null from a method whose whole job is
            // "create one."
            throw new RuntimeException('Cannot write a settlement snapshot while Audit::disableFor() is active.');
        }

        return $row;
    }
}
