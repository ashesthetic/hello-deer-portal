<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Users\Enums\EmploymentStatus;

test('a deactivated user cannot log in, regardless of role', function (): void {
    $user = User::factory()->create(['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an active user can log in', function (): void {
    $user = User::factory()->create(['is_active' => true]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('only an Active employment status may log in', function (EmploymentStatus $status): void {
    $user = User::factory()->status($status)->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
})->with([
    'on leave' => [EmploymentStatus::OnLeave],
    'terminated' => [EmploymentStatus::Terminated],
    'suspended' => [EmploymentStatus::Suspended],
]);
