<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fully derived and rewritten inside the same transaction as the parent
 * DailyEntry save, from the section_id_snapshot/section_name_snapshot
 * columns on each daily_entry_category_sales row — never from live
 * section_department membership. Materialised rather than computed on
 * read so month-end reporting is a single query and historical rollups
 * stay frozen even if a department later moves to a different section.
 *
 * Categories with no section land in a synthetic "Unassigned" bucket
 * that is displayed on the form but NOT persisted as a row here —
 * section_id is therefore never NULL on a real row; a NULL
 * section_id_snapshot on the category side simply contributes no row at
 * all to this table.
 *
 * section_id carries no foreign key — same reasoning as
 * daily_entry_category_sales.section_id_snapshot: a frozen historical
 * value carried forward from that snapshot, never meant to be
 * dereferenced against sections' current state.
 *
 * The (daily_entry_id, section_id) uniqueness must be soft-delete-aware,
 * not a plain composite unique(): DailyEntryService::rewriteSectionTotals()
 * soft-deletes every existing row for the entry and recreates them fresh
 * in the same transaction (a real "delete then reinsert", not an
 * update-in-place), so a plain unique index would collide the moment a
 * section's new row is inserted right after its own just-trashed
 * predecessor — the trashed row is still there, deleted_at set, still
 * occupying the (daily_entry_id, section_id) slot as far as a
 * NULL-oblivious unique index is concerned. Same shadow-column technique
 * as daily_entries' own (store_id, business_date) — see that migration's
 * docblock and .claude/rules/soft-deletes.md's "Unique constraints"
 * section — hand-rolled again here since Blueprint::uniqueActive() only
 * supports a single column, not this composite pair.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entry_section_totals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('daily_entry_id')->constrained();
            $table->unsignedBigInteger('section_id');
            $table->string('section_name_snapshot');

            $table->integer('sales_cents')->default(0);
            $table->integer('gst_cents')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedBigInteger('section_id_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            $table->unique(['daily_entry_id', 'section_id', 'section_id_active_uid'], 'daily_entry_section_totals_active_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entry_section_totals');
    }
};
