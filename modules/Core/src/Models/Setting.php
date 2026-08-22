<?php

declare(strict_types=1);

namespace Modules\Core\Models;

/**
 * Backing store for Modules\Core\Services\SettingsStore. Don't query this
 * model directly outside SettingsStore — it owns the cache invalidation.
 */
final class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
