<?php

declare(strict_types=1);

namespace Modules\Entry\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * section_department.department_id deliberately carries no foreign key
 * (see that migration's own docblock and docs/external-tables.md) —
 * pb_departments is manually reimported by an external system on its
 * own schedule, and a constraint would either block that import or
 * cascade-delete this app's own section data. The tradeoff is that
 * drift is possible and silent unless something looks for it — this
 * command is that something: it reports every pivot row whose
 * department_id no longer matches a real department, so an admin can
 * decide whether to remove a stale assignment rather than finding out
 * only when a section's edit screen quietly shows "Unknown department".
 *
 * Doesn't fix anything — there's no FK to violate in the first place,
 * so nothing here is "broken" in a way a migration could repair. A
 * human reads the report and acts (or waits for the next import to
 * bring the department_number back).
 */
final class CheckSectionDepartmentOrphansCommand extends Command
{
    protected $signature = 'sections:check-orphans';

    protected $description = 'Report section_department pivot rows whose department_id has no matching pb_departments row';

    public function handle(): int
    {
        $orphans = DB::table('section_department')
            ->join('sections', 'sections.id', '=', 'section_department.section_id')
            ->leftJoin('pb_departments', 'section_department.department_id', '=', 'pb_departments.department_number')
            ->whereNull('pb_departments.department_number')
            ->select('section_department.id', 'section_department.section_id', 'sections.name as section_name', 'section_department.department_id')
            ->orderBy('section_department.id')
            ->get();

        if ($orphans->isEmpty()) {
            $this->info('sections:check-orphans: no orphaned pivot rows found.');

            return self::SUCCESS;
        }

        $this->warn("sections:check-orphans: {$orphans->count()} orphaned pivot row(s) found — department_id no longer exists in pb_departments:");

        $this->table(
            ['pivot id', 'section', 'department_id'],
            $orphans->map(fn ($row): array => [$row->id, "#{$row->section_id} {$row->section_name}", $row->department_id])->all(),
        );

        return self::FAILURE;
    }
}
