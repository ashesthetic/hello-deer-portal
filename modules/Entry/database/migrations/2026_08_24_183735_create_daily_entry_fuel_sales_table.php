<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per fuel grade (regular, midgrade, premium, diesel —
 * Modules\Entry\Enums\FuelGrade), not four quantity/sale/avg-price column
 * triplets on the parent — the same "one row per fixed enum case" shape
 * daily_entry_card_transactions already established for Terminal. All
 * four rows are always created alongside the parent DailyEntry, zeroed if
 * unused; the service upserts by (daily_entry_id, grade), never deletes
 * and recreates, so a plain unique index (not the soft-delete-aware
 * uniqueActive()/shadow-column technique daily_entry_section_totals
 * needs for its own delete-and-rewrite strategy) is enough here.
 *
 * volume_thousandths (litres x1000, Modules\Core\Casts\FuelVolumeCast)
 * and sale_cents (Modules\Core\Casts\MoneyCast) are both typed in
 * directly from the printed report. Average price per litre is NOT a
 * column — DailyEntryFuelSale exposes it as an accessor (sale_cents /
 * volume_thousandths, Modules\Core\ValueObjects\FuelPrice), null when
 * volume is zero rather than a division-by-zero error.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entry_fuel_sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('daily_entry_id')->constrained();
            $table->string('grade', 10); // Modules\Entry\Enums\FuelGrade

            $table->unsignedInteger('volume_thousandths')->default(0); // litres x1000 — never negative
            $table->integer('sale_cents')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['daily_entry_id', 'grade']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entry_fuel_sales');
    }
};
