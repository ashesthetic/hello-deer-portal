<?php

declare(strict_types=1);

use Modules\Entry\Models\Department;

test('description is trimmed on read (the real table pads it with trailing spaces)', function (): void {
    $department = Department::factory()->createRaw(['description' => 'DAIRY   ']);

    expect($department->description)->toBe('DAIRY');
});

test('boolean columns cast correctly', function (): void {
    $department = Department::factory()->createRaw([
        'shift_report_flag' => true,
        'sales_summary_report' => false,
        'gift_card_department' => null,
    ]);

    expect($department->shift_report_flag)->toBeTrue()
        ->and($department->sales_summary_report)->toBeFalse()
        ->and($department->gift_card_department)->toBeNull();
});

test('the primary key is the natural department_number, not a surrogate id', function (): void {
    $department = Department::factory()->createRaw(['department_number' => '000042']);

    expect($department->getKeyName())->toBe('department_number')
        ->and($department->getIncrementing())->toBeFalse()
        ->and($department->getKey())->toBe('000042');
});
