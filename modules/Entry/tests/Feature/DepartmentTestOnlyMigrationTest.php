<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * pb_departments is an externally owned table — no migration in the
 * production path may create or alter it (see docs/external-tables.md).
 * The test-only migration guards both up() and down() with an
 * app()->environment('testing') check; this proves that guard actually
 * fires, not just that it reads correctly.
 */
test('the pb_departments migration only creates the table in the testing environment', function (): void {
    expect(Schema::hasTable('pb_departments'))->toBeTrue();

    Schema::dropIfExists('pb_departments');
    app()->instance('env', 'production');

    /** @var Migration $migration */
    $migration = require base_path('modules/Entry/database/migrations/2026_08_24_010925_create_pb_departments_table_for_testing_only.php');
    $migration->up();

    expect(Schema::hasTable('pb_departments'))->toBeFalse();

    app()->instance('env', 'testing');
    $migration->up();

    expect(Schema::hasTable('pb_departments'))->toBeTrue();
});

test('the pb_departments migration is a no-op down() in a non-testing environment', function (): void {
    app()->instance('env', 'production');

    /** @var Migration $migration */
    $migration = require base_path('modules/Entry/database/migrations/2026_08_24_010925_create_pb_departments_table_for_testing_only.php');
    $migration->down();

    app()->instance('env', 'testing');

    // Still there — down() no-opped rather than dropping a table a
    // production-environment invocation has no business touching.
    expect(Schema::hasTable('pb_departments'))->toBeTrue();
});
