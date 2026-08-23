<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;

/**
 * Backing store for Modules\Core\Services\SettingsStore. Don't query this
 * model directly outside SettingsStore — it owns the cache invalidation.
 */
#[Audited(AuditTier::Reference)]
final class Setting extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $fillable = ['key', 'value', 'group'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
