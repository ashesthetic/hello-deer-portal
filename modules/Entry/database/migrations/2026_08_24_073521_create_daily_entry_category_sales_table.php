<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per pb_departments category assigned sales on a daily entry.
 *
 * department_id carries NO foreign key, for exactly the reason
 * section_department's own department_id doesn't: pb_departments is
 * manually re-imported by an external system on its own schedule (see
 * docs/external-tables.md) — a constraint would either block the next
 * import or cascade-delete this app's own financial data, neither
 * acceptable. It's typed string(6) to match pb_departments.
 * department_number exactly (that table's real primary key — there is
 * no separate integer id), not foreignId().
 *
 * The four *_snapshot columns are written once at save time and never
 * refreshed — this is the deliberate difference from section_department,
 * which needs no snapshot because it isn't a financial record. A daily
 * entry is a financial record of what happened on a specific day: if a
 * department is renamed or renumbered by a later reimport, or moved into
 * a different section next month, last quarter's numbers must not
 * silently change underneath a report. Live lookups (via
 * DepartmentRepositoryContract) are correct for populating the create/
 * edit form; these frozen snapshots are correct for history.
 * department_number_snapshot duplicates department_id's own value at
 * save time — intentional: the snapshot set must stand on its own and
 * stay authoritative even if department_id's meaning ever changes,
 * rather than depending on readers cross-referencing the live-ish key.
 *
 * A department_id with no live match (department deleted/renumbered
 * since) renders as "Unknown category (#id)", using the snapshot name
 * where present — never blank, never an error. section_id_snapshot
 * carries no foreign key either, for the same reason: it's a frozen
 * historical value, never meant to be dereferenced against sections' current
 * state (a NULL value here means the category had no section assigned
 * at save time — the synthetic Unassigned bucket).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entry_category_sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('daily_entry_id')->constrained();
            $table->string('department_id', 6);

            $table->string('department_name_snapshot', 18);
            $table->string('department_number_snapshot', 6);
            $table->unsignedBigInteger('section_id_snapshot')->nullable();
            $table->string('section_name_snapshot')->nullable();

            $table->integer('sales_cents')->default(0);
            $table->integer('gst_cents')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['daily_entry_id', 'department_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entry_category_sales');
    }
};
