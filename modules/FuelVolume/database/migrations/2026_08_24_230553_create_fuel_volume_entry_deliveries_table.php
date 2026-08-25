<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per delivery ticket for a given fuel_volume_entries row and
 * grade — a repeater, not a single daily total, so a bill-of-lading
 * number can be captured alongside each delivery. A sibling cascade
 * child of FuelVolumeEntry (see its $cascadeDeletes), not nested through
 * fuel_volume_entry_grades, so the whole tree soft-deletes/restores
 * under one correlation ID at a single cascade level.
 *
 * fuel_volume_entry_grades.added_volume_ml is the materialized sum of
 * this grade's rows here, rewritten in the same transaction as the
 * parent save — see that table's own migration docblock.
 *
 * No DB-level unique on ticket_number: a hard constraint would need
 * store-wide, cross-entry scope to mean anything (the same ticket
 * number could legitimately recur across different stores or dates),
 * which is a bigger call than this table needs to make. A duplicate
 * within the same entry is instead a form-request-level warning, not a
 * blocking rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_volume_entry_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('fuel_volume_entry_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 8); // Modules\FuelVolume\Enums\FuelGrade

            $table->string('ticket_number');

            // Litres, x1000 integer (exact millilitres) — Modules\Core\Casts\FuelVolumeCast.
            $table->unsignedInteger('volume_ml');

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_volume_entry_deliveries');
    }
};
