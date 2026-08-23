<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every field on `users` beyond auth basics (role, is_active, store_id —
 * all already added by earlier Core migrations, before a Users module
 * existed) — identity, contact, emergency contact, and employment. The
 * sensitive half (SIN, wage, work-authorization status/expiry, ID/work-
 * permit file paths) lives on a separate `employee_confidential` table
 * instead — see that migration's own docblock and
 * docs/adr/0006-users-and-employee-confidential.md for why the split.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Identity
            $table->string('full_legal_name')->nullable()->after('name');
            $table->string('preferred_name')->nullable()->after('full_legal_name');
            $table->date('date_of_birth')->nullable()->after('preferred_name');

            // Contact & address
            $table->string('street_address')->nullable()->after('date_of_birth');
            $table->string('postal_code')->nullable()->after('street_address');
            $table->string('province')->nullable()->after('postal_code');
            $table->string('country')->nullable()->after('province');
            $table->string('phone')->nullable()->after('country');
            $table->string('alternate_phone')->nullable()->after('phone');

            // Emergency contact
            $table->string('ec_name')->nullable()->after('alternate_phone');
            $table->string('ec_relationship')->nullable()->after('ec_name');
            $table->string('ec_street_address')->nullable()->after('ec_relationship');
            $table->string('ec_postal_code')->nullable()->after('ec_street_address');
            $table->string('ec_province')->nullable()->after('ec_postal_code');
            $table->string('ec_country')->nullable()->after('ec_province');
            $table->string('ec_phone')->nullable()->after('ec_country');
            $table->string('ec_alternate_phone')->nullable()->after('ec_phone');

            // Employment
            $table->string('position')->nullable()->after('ec_alternate_phone');
            $table->foreignId('team_id')->nullable()->after('position')->constrained('teams')->nullOnDelete();
            $table->date('hire_date')->nullable()->after('team_id');
            $table->string('photo_path')->nullable()->after('hire_date');
            // Employment status — Active/OnLeave/Terminated/Suspended. See
            // Modules\Users\Enums\EmploymentStatus. Column is "status",
            // not "employment_status" — the field name the spec calls
            // for, distinct in meaning from `is_active` (see that
            // enum's own docblock).
            $table->string('status')->default('active')->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('team_id');
            $table->dropColumn([
                'full_legal_name', 'preferred_name', 'date_of_birth',
                'street_address', 'postal_code', 'province', 'country', 'phone', 'alternate_phone',
                'ec_name', 'ec_relationship', 'ec_street_address', 'ec_postal_code', 'ec_province', 'ec_country', 'ec_phone', 'ec_alternate_phone',
                'position', 'hire_date', 'photo_path', 'status',
            ]);
        });
    }
};
