<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Modules\Core\Rules\UniqueActive;

beforeEach(function (): void {
    Schema::create('unique_active_rule_test_widgets', function ($table): void {
        $table->id();
        $table->string('email');
        $table->timestamps();
        $table->softDeletes();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('unique_active_rule_test_widgets');
});

test('validation fails against an active row with the same value', function (): void {
    DB::table('unique_active_rule_test_widgets')->insert(['email' => 'a@example.com']);

    $validator = Validator::make(
        ['email' => 'a@example.com'],
        ['email' => [UniqueActive::rule('unique_active_rule_test_widgets', 'email')]],
    );

    expect($validator->fails())->toBeTrue();
});

test('validation passes against a trashed row with the same value', function (): void {
    DB::table('unique_active_rule_test_widgets')->insert([
        'email' => 'a@example.com',
        'deleted_at' => now(),
    ]);

    $validator = Validator::make(
        ['email' => 'a@example.com'],
        ['email' => [UniqueActive::rule('unique_active_rule_test_widgets', 'email')]],
    );

    expect($validator->fails())->toBeFalse();
});

test('->ignore() excludes the record being edited', function (): void {
    $id = DB::table('unique_active_rule_test_widgets')->insertGetId(['email' => 'a@example.com']);

    $validator = Validator::make(
        ['email' => 'a@example.com'],
        ['email' => [UniqueActive::rule('unique_active_rule_test_widgets', 'email', $id)]],
    );

    expect($validator->fails())->toBeFalse();
});
