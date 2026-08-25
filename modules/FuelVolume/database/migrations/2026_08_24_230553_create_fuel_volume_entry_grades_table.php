<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per fuel grade (regular, premium, diesel —
 * Modules\FuelVolume\Enums\FuelGrade), not three sets of columns on the
 * parent. All three rows are always created alongside the parent
 * FuelVolumeEntry, zeroed if unused — the form binds to existing rows
 * rather than creating them lazily, the same behaviour
 * daily_entry_card_transactions already has for its own two terminal
 * rows. added_volume_ml is a materialized rollup summed from this
 * grade's fuel_volume_entry_deliveries rows, rewritten inside the same
 * transaction as the parent save (.claude/rules/snapshotting.md's
 * aggregate-rollup pattern) — never written directly by the form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_volume_entry_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('fuel_volume_entry_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 8); // Modules\FuelVolume\Enums\FuelGrade

            // Litres, x1000 integer (exact millilitres) — Modules\Core\Casts\FuelVolumeCast.
            $table->unsignedInteger('tc_volume_ml')->default(0);

            // Tenths of a millimetre (== hundredths of a centimetre, the
            // gauge's native precision) — Modules\Core\Casts\ProductHeightCast.
            $table->unsignedInteger('product_height_mm_tenths')->default(0);

            // Dollars per litre, x1000 integer (exact mills-per-litre) —
            // Modules\Core\Casts\FuelPriceCast.
            $table->unsignedInteger('price_per_litre_mills')->default(0);

            // Materialized rollup, not form-writable — see docblock above.
            $table->unsignedInteger('added_volume_ml')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Plain unique — these rows only ever soft-delete via the
            // parent's cascade, never independently, so the shadow-column
            // technique isn't needed here.
            $table->unique(['fuel_volume_entry_id', 'grade']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_volume_entry_grades');
    }
};
