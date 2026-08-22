<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Casts\BusinessDateCast;
use Modules\Core\Concerns\HasBusinessDate;

/**
 * A throwaway fixture model, not a real business model — Core's own
 * tests can't depend on Demo (or any other module) to prove
 * HasBusinessDate works.
 */
final class HasBusinessDateTestRecord extends EloquentModel
{
    use HasBusinessDate;

    protected $table = 'has_business_date_test_records';

    protected $fillable = ['business_date'];

    protected function casts(): array
    {
        return ['business_date' => BusinessDateCast::class];
    }
}

beforeEach(function (): void {
    Schema::create('has_business_date_test_records', function ($table): void {
        $table->id();
        $table->date('business_date')->nullable();
        $table->timestamps();
    });

    config(['core.business_day_start_offset' => '00:00']);
});

afterEach(function (): void {
    Schema::dropIfExists('has_business_date_test_records');
    CarbonImmutable::setTestNow();
});

test('a record created at 10pm Alberta on Aug 21 gets business_date Aug 21, not the 22nd', function (): void {
    // 2026-08-21 22:00:00 Alberta local (MDT, UTC-6) == 2026-08-22 04:00:00 UTC.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-22 04:00:00', 'UTC'));

    $record = HasBusinessDateTestRecord::query()->create([]);

    expect($record->business_date->format('Y-m-d'))->toBe('2026-08-21');
});

test('an explicitly pre-set business_date is not overwritten', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-22 04:00:00', 'UTC'));

    $record = HasBusinessDateTestRecord::query()->create(['business_date' => '2026-01-01']);

    expect($record->business_date->format('Y-m-d'))->toBe('2026-01-01');
});

test('a 4am transaction with a 6am cutover gets the previous business date', function (): void {
    config(['core.business_day_start_offset' => '06:00']);

    // 2026-08-13 04:00:00 Alberta local == 2026-08-13 10:00:00 UTC.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-13 10:00:00', 'UTC'));

    $record = HasBusinessDateTestRecord::query()->create([]);

    expect($record->business_date->format('Y-m-d'))->toBe('2026-08-12');
});
