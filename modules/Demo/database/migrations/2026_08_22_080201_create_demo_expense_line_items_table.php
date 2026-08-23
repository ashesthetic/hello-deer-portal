<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_expense_line_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            // No DB-level cascadeOnDelete() — a soft delete never removes
            // the parent row, so a real FK cascade would never fire
            // anyway. Cascading is an app-level concern
            // ($cascadeDeletes/SoftDeleteCascade), not a DB one.
            $table->foreignId('demo_expense_id')->constrained();
            $table->string('description');
            $table->integer('amount_cents')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_expense_line_items');
    }
};
