<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table): void {
            // Signed, not unsignedInteger — a section can trade at a
            // loss, so a negative profit percentage is a normal value,
            // not an error condition. Scaled x100 (2 decimal places —
            // "basis points" relative to the percentage itself, e.g.
            // 1250 = 12.50%), the same integer-scaling convention as
            // fuel price/volume. See Modules\Core\ValueObjects\Percentage.
            $table->integer('profit_percentage_basis_points')->default(0)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table): void {
            $table->dropColumn('profit_percentage_basis_points');
        });
    }
};
