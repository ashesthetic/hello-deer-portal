<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as BaseModel;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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
 */
abstract class Model extends BaseModel
{
    use HasFactory;

    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'subject');
    }
}
