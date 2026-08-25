<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parent record of a store's daily fuel-tank reading — one row per
 * (store_id, business_date). Entered independently of daily_entries (see
 * docs/modules/fuel-volume.md for why there is no foreign key between
 * the two): different roles, different time of day, same physical
 * tanks. status is Modules\FuelVolume\Enums\FuelVolumeEntryStatus
 * (draft/complete); a complete entry can only be reopened by manager and
 * above (FuelVolumeEntryPolicy), not reflected in this schema itself.
 * $cascadeDeletes on the model covers both 'grades' and 'deliveries' as
 * sibling relations, so one ->deleteWithReason() call soft-deletes the
 * whole tree under one correlation ID.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_volume_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();

            // Business date, not calendar date — see HasBusinessDate +
            // BusinessDateCast on the model, and .claude/rules/datetime.md.
            $table->date('business_date');
            $table->string('status')->default('draft'); // Modules\FuelVolume\Enums\FuelVolumeEntryStatus

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Unique on (store_id, business_date), ignoring soft-deleted
            // rows — the same hand-rolled composite shadow-column
            // technique daily_entries uses (.claude/rules/soft-deletes.md's
            // "Unique constraints" section); uniqueActive() only covers a
            // single column. Explicit, short index name — the default
            // generated name exceeds MySQL's 64-char identifier limit for
            // this column combination.
            $table->unsignedBigInteger('business_date_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            $table->unique(['store_id', 'business_date', 'business_date_active_uid'], 'fuel_volume_entries_store_business_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_volume_entries');
    }
};
