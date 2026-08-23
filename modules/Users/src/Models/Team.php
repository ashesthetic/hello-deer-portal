<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;

/**
 * A named grouping of employees (e.g. "Cashiers", "Overnight") — a
 * lookup/org-structure table, not per-store business data (see this
 * model's migration for why there's no store_id), so `Reference` tier
 * like Setting/TaxRate/Store. Owned by the Users module (its only real
 * consumer); menu-nested under a "Tools" label with no Tools module
 * behind it — see docs/adr/0006-users-and-employee-confidential.md.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 */
#[Audited(AuditTier::Reference)]
final class Team extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $fillable = ['name', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Only active-team assignments — a trashed team's members were
     * already reassigned before it could be deleted (TeamController
     * blocks the delete otherwise), so this never needs withTrashed().
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
