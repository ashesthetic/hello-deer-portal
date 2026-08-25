<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Number of items sold under this category on this daily entry — a
 * plain unsigned count, never money, same shape as
 * daily_entries.total_transactions/fuel_transactions/store_transactions.
 * Typed in from the printed report per category, alongside sales_cents/
 * gst_cents, so it carries no reconciliation check of its own (no
 * report-level "items sold" total exists on daily_entries to cross-check
 * it against, unlike sales_cents/gst_cents against item_sales_cents/
 * item_gst_cents).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_entry_category_sales', function (Blueprint $table): void {
            $table->unsignedInteger('item_count')->default(0)->after('gst_cents');
        });
    }

    public function down(): void
    {
        Schema::table('daily_entry_category_sales', function (Blueprint $table): void {
            $table->dropColumn('item_count');
        });
    }
};
