<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\PercentageCast;
use Modules\Core\Concerns\AuditsPivotChanges;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Percentage;

/**
 * section_department has no foreign key on department_id (see that
 * migration's own docblock and docs/external-tables.md) — a pivot row
 * can point at a department_number the next pb_departments reimport
 * has since deleted or renumbered. departments() (a plain
 * BelongsToMany, INNER JOIN under the hood) silently omits an
 * orphaned row — correct for "how many departments does this section
 * have that we can actually name," e.g. the index screen's count, but
 * wrong for anything that must show *every* assignment, orphaned or
 * not. departmentPivotRows() + formatDepartmentLabel() are the
 * orphan-aware pair for that: read every raw pivot row, then resolve
 * each id through Modules\Entry\Contracts\DepartmentRepositoryContract
 * (the controller's job, not this model's — see that contract) into
 * either the real label or "Unknown department (#id)".
 *
 * Deleting a section never touches section_department at all —
 * soft-deleting is an UPDATE (deleted_at), not a real DELETE, so the
 * pivot rows are simply left exactly as they are; restoring the
 * section finds them still there with no cascade/restore step needed.
 * $cascadeDeletes is deliberately NOT set for this relation — see
 * .claude/rules/soft-deletes.md's "Cascades" section: that mechanism
 * is for real Eloquent relations (hasMany/hasOne), not a raw
 * BelongsToMany pivot table, and would be the wrong tool even if it
 * could apply here.
 *
 * @property string $name
 * @property Percentage $profit_percentage_basis_points
 */
#[Audited(AuditTier::Operational)]
final class Section extends Model implements SoftDeletable
{
    use AuditsPivotChanges, BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'is_active',
        'profit_percentage_basis_points',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'profit_percentage_basis_points' => PercentageCast::class,
        ];
    }

    /**
     * The Eloquent relation — INNER JOIN, so an orphaned pivot row
     * (department_id with no matching pb_departments row) is silently
     * absent from the results. Right for a department *count*; wrong
     * for rendering every assignment. See departmentPivotRows() below.
     */
    /**
     * Store lives in Core; allowed cross-module read (see
     * docs/adr/0001-module-boundaries.md). Needed for Factory::for()'s
     * relation-name-guessing convention, same as DemoExpense::store().
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'section_department', 'section_id', 'department_id')
            ->withTimestamps();
    }

    /**
     * Replaces this section's department assignments and writes one
     * audit row for the change (pivot attach/detach/sync fires no
     * Eloquent model events on its own — see
     * Modules\Core\Concerns\AuditsPivotChanges). $departmentIds are
     * pb_departments.department_number values (strings), not integers.
     *
     * @param  array<int, string>  $departmentIds
     */
    public function syncDepartments(array $departmentIds): void
    {
        $this->auditedSync($this->departments(), $departmentIds);
    }

    /**
     * Every section_department row for this section, orphaned or not
     * — a raw pivot-table read, deliberately bypassing the
     * INNER-JOIN'd departments() relation so an orphaned row is
     * visible here instead of silently missing. Each row is
     * {id, section_id, department_id, created_at, updated_at}.
     *
     * @return Collection<int, \stdClass>
     */
    public function departmentPivotRows(): Collection
    {
        return DB::table('section_department')->where('section_id', $this->id)->get();
    }

    /**
     * The display label for one department_id, given the real
     * Department if one was found (or null if the id is orphaned) —
     * the caller does the DepartmentRepositoryContract::find() lookup;
     * this is a pure formatting helper so it needs no dependency to
     * exist or be tested.
     */
    public static function formatDepartmentLabel(?Department $department, string $departmentId): string
    {
        if ($department === null) {
            return "Unknown department (#{$departmentId})";
        }

        return $department->description;
    }
}
