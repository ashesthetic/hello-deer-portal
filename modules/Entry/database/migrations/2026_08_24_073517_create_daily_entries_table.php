<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parent record of a store's daily till/shift reconciliation — one
 * row per (store_id, business_date). Every *_cents column is typed in
 * from the printed report exactly as shown, even when it disagrees with
 * its own components (fuel_sales + item_sales vs total_sales, for
 * instance) — reconciliation is Modules\Entry's DailyEntryReconciler's
 * job (Phase 2), and it only ever warns, never blocks a save or
 * rewrites a typed-in value. total_gst_cents and loyalty_total_cents are
 * deliberately NOT columns — DailyEntry exposes them as accessors
 * (fuel_gst_cents + item_gst_cents, journey_discount_cents +
 * aeroplan_discount_cents) and the form requests reject either if
 * submitted. variance_cents is the one column the reconciler itself
 * writes — the aggregate variance from its last run, so an "entries
 * that don't balance" report doesn't need to recompute every check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();

            // Business date, not calendar date — see HasBusinessDate +
            // BusinessDateCast on the model, and .claude/rules/datetime.md.
            $table->date('business_date');
            $table->string('status')->default('draft'); // Modules\Entry\Enums\DailyEntryStatus

            // Sale
            $table->integer('total_sales_cents')->default(0);
            $table->integer('fuel_sales_cents')->default(0);
            $table->integer('item_sales_cents')->default(0);
            $table->integer('store_discount_cents')->default(0); // legitimately negative
            $table->integer('penny_rounding_cents')->default(0); // legitimately negative
            $table->unsignedInteger('safedrop_count')->default(0);
            $table->integer('safedrop_total_cents')->default(0);
            $table->integer('cash_on_hand_cents')->default(0);

            // GST — total_gst_cents is an accessor, not a column (see docblock above)
            $table->integer('fuel_gst_cents')->default(0);
            $table->integer('item_gst_cents')->default(0);

            // Sale breakdown
            $table->integer('pos_sale_cents')->default(0);
            $table->integer('cash_sale_cents')->default(0);
            $table->integer('loyalty_cents')->default(0);
            $table->integer('coupon_cents')->default(0);
            $table->integer('payouts_cents')->default(0);

            // Payout breakdown
            $table->integer('pos_payout_cents')->default(0);
            $table->integer('lotto_payout_cents')->default(0);
            $table->integer('cashback_payout_cents')->default(0);
            $table->integer('uhaul_payout_cents')->default(0);
            $table->integer('vendor_payout_cents')->default(0);

            // Transaction summary
            $table->unsignedInteger('total_transactions')->default(0);
            $table->unsignedInteger('fuel_transactions')->default(0);
            $table->unsignedInteger('store_transactions')->default(0);

            // Loyalty — loyalty_total_cents is an accessor, not a column (see docblock above)
            $table->integer('journey_discount_cents')->default(0);
            $table->integer('aeroplan_discount_cents')->default(0);

            // Reconciler output (Phase 2) — written by DailyEntryReconciler, never by a form
            $table->integer('variance_cents')->default(0);

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Unique on (store_id, business_date), ignoring soft-deleted rows.
            // Blueprint::uniqueActive() only supports a single column (its
            // shadow column is always named {$column}_active_uid, and it
            // only ever unique-indexes [$column, $shadowColumn]) — this
            // hand-rolls the exact same technique
            // (.claude/rules/soft-deletes.md's "Unique constraints" section)
            // against the composite key directly instead of extending the
            // shared macro for a two-column case this is (so far) the only
            // user of.
            $table->unsignedBigInteger('business_date_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            // Explicit, short index name — the default generated name
            // (table + every column concatenated) exceeds MySQL's 64-char
            // identifier limit for this particular column combination.
            $table->unique(['store_id', 'business_date', 'business_date_active_uid'], 'daily_entries_store_business_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entries');
    }
};
