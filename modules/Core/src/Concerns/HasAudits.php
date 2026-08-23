<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Core\Models\Audit;

/**
 * The same audits() relation Modules\Core\Models\Model gives every module
 * model for free, for the one model that sits outside that hierarchy —
 * App\Models\User extends Illuminate\Foundation\Auth\User, not Core's
 * base Model. Auditing itself needs no trait (the global eloquent.*
 * listener covers User automatically); this exists purely for the
 * ->audits() convenience relation.
 */
trait HasAudits
{
    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'subject');
    }
}
