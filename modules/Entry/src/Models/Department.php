<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;
use Modules\Core\Attributes\NotAudited;
use Modules\Core\Attributes\NotSoftDeleted;
use Modules\Core\Concerns\ReadOnlyModel;
use Modules\Core\Models\Model;

/**
 * pb_departments — owned and manually re-imported by the store's POS
 * system, never by this portal. Physically read-only (see
 * Modules\Core\Concerns\ReadOnlyModel) and structurally unlike every
 * other model in this app: no store_id (a single shared lookup table,
 * not per-store data), no soft deletes, no audit trail, and a natural
 * string primary key instead of a surrogate auto-increment id — none
 * of that is a choice, it's what the real table actually looks like.
 * See docs/external-tables.md for the full introspected schema, which
 * app owns it, and why the import can change this table's shape
 * without warning.
 *
 * @property string $department_number
 * @property string $description trimmed on read, see description() below
 * @property bool $shift_report_flag
 * @property bool $sales_summary_report
 * @property string|null $owner
 * @property bool|null $bt9000_inventory_control
 * @property string|null $conexxus_product_code
 * @property bool|null $gift_card_department
 * @property int|null $age_requirements
 * @property string|null $default_item
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[NotAudited('read-only external table')]
#[NotSoftDeleted('external table, not owned by this app')]
final class Department extends Model
{
    use ReadOnlyModel;

    protected $table = 'pb_departments';

    protected $primaryKey = 'department_number';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'shift_report_flag' => 'boolean',
            'sales_summary_report' => 'boolean',
            'bt9000_inventory_control' => 'boolean',
            'gift_card_department' => 'boolean',
            'age_requirements' => 'integer',
        ];
    }

    /**
     * The real table's fixed-width import pads this to 18 characters
     * with trailing spaces (e.g. "DAIRY             ") — trimmed on
     * read so nothing downstream (a <select> option, a multiselect
     * label) has to remember to do it itself.
     */
    protected function description(): Attribute
    {
        return Attribute::make(get: fn (string $value): string => trim($value));
    }
}
