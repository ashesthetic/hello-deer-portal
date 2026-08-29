<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Models\Store;
use Modules\Users\Contracts\MaskedSinReader;
use Modules\Users\Models\EmployeeConfidential;
use Modules\Users\Repositories\MaskedSinRepository;

beforeEach(function (): void {
    $this->reader = app(MaskedSinReader::class);
});

test('the contract resolves to the repository', function (): void {
    expect($this->reader)->toBeInstanceOf(MaskedSinRepository::class);
});

test('maskedSinFor() returns only the masked form, never the real SIN', function (): void {
    $store = Store::factory()->create();
    $employee = User::factory()->create(['store_id' => $store->id]);
    EmployeeConfidential::factory()->for($employee)->create(['sin_number' => '046454286']);

    expect($this->reader->maskedSinFor($employee->id))
        ->toBe('•••-•••-286')
        ->not->toContain('046454286');
});

test('maskedSinFor() is null when the employee has no confidential row', function (): void {
    $store = Store::factory()->create();
    $employee = User::factory()->create(['store_id' => $store->id]);

    expect($this->reader->maskedSinFor($employee->id))->toBeNull();
});
