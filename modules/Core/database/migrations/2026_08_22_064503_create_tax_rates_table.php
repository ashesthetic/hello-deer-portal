<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reference data (GST at 5%, no Alberta PST), not a per-store business
 * record — no store_id. Rows are dated, not updated in place, so a rate
 * change never rewrites what a past sale was actually taxed at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('code'); // e.g. "GST"
            $table->string('name');
            $table->string('jurisdiction')->default('CA-AB');
            $table->unsignedInteger('rate_basis_points'); // 500 = 5.00%
            $table->date('effective_from');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['code', 'is_active', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
