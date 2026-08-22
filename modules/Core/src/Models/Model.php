<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as BaseModel;

/**
 * Every module model extends this rather than the framework class
 * directly. Not every model needs store-scoping or soft deletes (lookup
 * tables, pivot-ish records) — those are opt-in via the
 * Modules\Core\Concerns\BelongsToStore / Auditable traits and Laravel's
 * own SoftDeletes on the models that are genuinely per-store or
 * financial, per docs/adr/0001-module-boundaries.md.
 */
abstract class Model extends BaseModel
{
    use HasFactory;
}
