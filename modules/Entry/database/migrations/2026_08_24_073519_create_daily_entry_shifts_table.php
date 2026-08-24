<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per shift number entered on a daily entry — an arbitrary
 * count (three, four, or more), never assumed fixed. "Shifts" on the
 * parent record is a derived, read-only count of these rows, not a
 * separately typed number. store_id is redundant with the parent's own
 * store_id but present anyway — see DemoExpenseLineItem, the
 * established precedent for a Financial-tier cascade child carrying its
 * own store_id + BelongsToStore alongside the parent's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entry_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            // No DB-level cascadeOnDelete() — a soft delete never removes
            // the parent row, so a real FK cascade would never fire; app-level
            // cascading is $cascadeDeletes/SoftDeleteCascade instead.
            $table->foreignId('daily_entry_id')->constrained();
            $table->string('shift_number');
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['daily_entry_id', 'shift_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entry_shifts');
    }
};
