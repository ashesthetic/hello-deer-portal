<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Store;
use Modules\Entry\Models\Department;
use Modules\Entry\Models\Section;

test('sections:check-orphans finds a deliberately orphaned row', function (): void {
    $store = Store::factory()->create();
    $department = Department::factory()->createRaw(['department_number' => '500001']);
    $section = Section::factory()->for($store)->create();

    $section->syncDepartments([$department->department_number]);

    $this->artisan('sections:check-orphans')->assertExitCode(0);

    // Simulates the next manual reimport removing a department that's
    // still referenced by a pivot row — no FK exists to prevent this.
    DB::table('pb_departments')->where('department_number', $department->department_number)->delete();

    $this->artisan('sections:check-orphans')
        ->assertExitCode(1)
        ->expectsOutputToContain('1 orphaned pivot row(s) found');
});

test('sections:check-orphans reports nothing when every pivot row resolves', function (): void {
    $store = Store::factory()->create();
    $department = Department::factory()->createRaw(['department_number' => '500002']);
    $section = Section::factory()->for($store)->create();
    $section->syncDepartments([$department->department_number]);

    $this->artisan('sections:check-orphans')
        ->assertExitCode(0)
        ->expectsOutputToContain('no orphaned pivot rows found');
});
