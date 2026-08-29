<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Provenance: which work_hours rows fed a paystub's worked_minutes_snapshot,
 * frozen at generation time. work_hour_id is a snapshot pointer, not a
 * live join — deliberately no foreign key, matching
 * .claude/rules/snapshotting.md's "no FK on a snapshot column that
 * points outside this app's control": a later edit, adjustment, or
 * void of the source work_hours row must never be blocked by, or
 * silently corrupt, a past paystub's provenance record. work_date and
 * worked_minutes are themselves snapshots (the source row's values at
 * generation time), not live-joined either.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paystub_hour_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('paystub_id')->constrained('paystubs')->cascadeOnDelete();

            $table->unsignedInteger('work_hour_id'); // snapshot pointer, no FK — see docblock
            $table->date('work_date_snapshot');
            $table->unsignedInteger('worked_minutes_snapshot');

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('paystub_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paystub_hour_sources');
    }
};
