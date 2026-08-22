<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

test('<x-datetime> renders the formatted value with a full-precision title', function (): void {
    $html = Blade::render('<x-datetime :value="$value" />', ['value' => '2026-08-13 21:45:30']);

    expect($html)->toContain('13 Aug 2026, 3:45pm')
        ->and($html)->toContain('title="Thursday, 13 August 2026 at 3:45pm"')
        ->and($html)->toContain('<time');
});

test('<x-datetime> supports a custom format and title-format', function (): void {
    $html = Blade::render(
        '<x-datetime :value="$value" format="dateShort" title-format="isoDateTime" />',
        ['value' => '2026-08-13 21:45:30']
    );

    expect($html)->toContain('13/08/2026')
        ->and($html)->toContain('title="2026-08-13 15:45"');
});

test('<x-datetime> renders the placeholder for a null value', function (): void {
    $html = Blade::render('<x-datetime :value="$value" />', ['value' => null]);

    expect($html)->toContain('—')
        ->and($html)->toContain('<span');
});
