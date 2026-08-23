<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The sensitive half of an employee's record, split from `users` on
 * purpose — see docs/adr/0006-users-and-employee-confidential.md. 1:1
 * with users via user_id; no store_id (like `users` itself, this is
 * identity data, not per-store business data — see
 * Modules\Users\Models\EmployeeConfidential's own docblock).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_confidential', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Encrypted at rest via Laravel's `encrypted` cast — see
            // EmployeeConfidential::casts(). Redacted in the audit trail
            // by name, not just the pre-existing `*_sin`/`*sin_number*`
            // glob patterns in config/audit.php — see that file.
            $table->text('sin_number')->nullable();
            $table->unsignedInteger('hourly_wage_cents')->nullable();
            $table->string('status_in_canada')->nullable();
            $table->date('status_expiry_date')->nullable();
            $table->string('id_file_path')->nullable();
            $table->string('id_file_original_name')->nullable();
            $table->string('work_permit_file_path')->nullable();
            $table->string('work_permit_file_original_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_confidential');
    }
};
