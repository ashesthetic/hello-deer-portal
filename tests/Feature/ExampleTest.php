<?php

declare(strict_types=1);
use App\Models\User;

test('a guest hitting / is redirected to login', function (): void {
    $this->get('/')->assertRedirect(route('login'));
});

test('an authenticated user hitting / is redirected to the dashboard', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('dashboard'));
});
