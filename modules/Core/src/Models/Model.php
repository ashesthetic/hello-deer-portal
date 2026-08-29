<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as BaseModel;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Core\Support\TransactionSafetyNet;

/**
 * Every module model extends this rather than the framework class
 * directly. Not every model needs store-scoping or soft deletes (lookup
 * tables, pivot-ish records) — those are opt-in via the
 * Modules\Core\Concerns\BelongsToStore trait and Laravel's own
 * SoftDeletes on the models that are genuinely per-store or financial,
 * per docs/adr/0001-module-boundaries.md.
 *
 * audits() is here, not behind a trait — every model that extends this
 * class is already audited automatically by the global eloquent.*
 * listener (see .claude/rules/auditing.md), so the relation to browse
 * its own history is free too, with nothing to opt into.
 * Modules\Core\Concerns\HasAudits carries the same relation for
 * App\Models\User, the one model outside this hierarchy.
 *
 * save() is wrapped in Modules\Core\Support\TransactionSafetyNet — see
 * that class's own docblock for why: without it, a save that fails
 * partway through Modules\Core\Listeners\AuditEloquentEvents's
 * Financial-tier transaction wrapping can leave the connection's
 * transaction depth desynced from what a caller's own DB::transaction()
 * expects, silently breaking atomicity on rollback. A no-op for every
 * save that succeeds, and for any model whose save never opens a
 * transaction of its own.
 */
abstract class Model extends BaseModel
{
    use HasFactory;

    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'subject');
    }

    public function save(array $options = [])
    {
        return TransactionSafetyNet::guard(fn () => parent::save($options));
    }
}
