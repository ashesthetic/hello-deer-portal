<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;

/**
 * A physical store/gas station location. There is exactly one row today,
 * but every business table already carries store_id — adding a second
 * store later is a data change, never a schema or module-code change.
 *
 * @property int $id
 * @property string $name
 * @property string|null $timezone
 * @property bool $is_active
 */
#[Audited(AuditTier::Reference)]
final class Store extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $fillable = ['name', 'timezone', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
