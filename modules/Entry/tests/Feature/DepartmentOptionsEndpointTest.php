<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Entry\Models\Department;

test('the departments options endpoint returns trimmed labels keyed by department_number, for admin+', function (): void {
    $admin = User::factory()->role(Role::Admin)->create();
    Department::factory()->createRaw(['department_number' => '000002', 'description' => 'DAIRY   ']);
    Department::factory()->createRaw(['department_number' => '000003', 'description' => 'MEAT']);

    $this->actingAs($admin)
        ->getJson(route('entry.departments.options'))
        ->assertOk()
        ->assertExactJson([
            '000002' => 'DAIRY',
            '000003' => 'MEAT',
        ]);
});

test('the departments options endpoint is forbidden below admin', function (): void {
    $manager = User::factory()->role(Role::Manager)->create();

    $this->actingAs($manager)
        ->getJson(route('entry.departments.options'))
        ->assertForbidden();
});
