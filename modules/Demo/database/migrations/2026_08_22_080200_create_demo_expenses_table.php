<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "prove it" model for the universal soft-delete system —
 * Financial-tier (so deletion-reason enforcement is real), with a
 * cascade child (DemoExpenseLineItem). See .claude/rules/soft-deletes.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->string('vendor_name');
            $table->integer('amount_cents')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_expenses');
    }
};
