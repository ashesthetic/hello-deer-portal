<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per terminal (pos, afd — Modules\Entry\Enums\Terminal), not
 * twenty columns on the parent. Both rows are always created alongside
 * the parent DailyEntry, zeroed if unused — the form binds to existing
 * rows rather than creating them lazily. Card brand columns are named
 * off Modules\Entry\Enums\CardBrand::column() so the enum and this
 * table's columns can't drift apart. up_credit_cents is UnionPay
 * Credit — see CardBrand::UnionPayCredit's label.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entry_card_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('daily_entry_id')->constrained();
            $table->string('terminal', 4); // Modules\Entry\Enums\Terminal

            $table->integer('visa_cents')->default(0);
            $table->integer('mastercard_cents')->default(0);
            $table->integer('amex_cents')->default(0);
            $table->integer('commercial_cents')->default(0);
            $table->integer('up_credit_cents')->default(0);
            $table->integer('discover_cents')->default(0);
            $table->integer('interac_debit_cents')->default(0);
            $table->unsignedInteger('debit_transaction_count')->default(0);
            $table->unsignedInteger('credit_transaction_count')->default(0);

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['daily_entry_id', 'terminal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entry_card_transactions');
    }
};
