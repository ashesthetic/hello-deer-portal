<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The department_id column is named to match the relationship's
 * conventional pivot-key name, but it is NOT an integer id — it
 * stores pb_departments.department_number values (a string, e.g.
 * "000002"; see docs/external-tables.md), so it's typed to match that
 * column exactly (string, 6 chars), not foreignId().
 *
 * Deliberately has NO foreign key constraint against pb_departments:
 * that table is manually re-imported by an external system on its own
 * schedule (see docs/external-tables.md) — a constraint would either
 * block the next import (if it drops/renumbers a department still
 * referenced here) or cascade-delete this app's own section data,
 * neither of which this app controls or wants. Drift is made visible
 * instead, not prevented: modules/Entry/src/Console/Commands/
 * CheckSectionDepartmentOrphansCommand.php reports any pivot row whose
 * department_id no longer matches a real department, and the UI
 * renders an orphaned row as "Unknown department (#…)" rather than
 * blank or erroring — see Modules\Entry\Models\Section::departmentLabel().
 *
 * section_id, by contrast, IS constrained — sections is this app's own
 * table, and since sections are never hard-deleted (forceDelete is
 * banned outright, see .claude/rules/soft-deletes.md), a real ON
 * DELETE CASCADE here is a defensive backstop that should never
 * actually fire in practice.
 *
 * No soft-delete columns on this table — a pivot table is the
 * documented exception to "every model soft-deletes" (see
 * .claude/rules/soft-deletes.md). Deleting a section never touches
 * this table at all: soft-deleting is an UPDATE, not a DELETE, so
 * these rows are simply left exactly as they are, and restoring the
 * section finds them still there — see docs/adr and
 * Modules\Entry\Models\Section's own docblock for the full reasoning.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_department', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('department_id', 6);
            $table->timestamps();

            $table->unique(['section_id', 'department_id']);
            $table->index('department_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_department');
    }
};
