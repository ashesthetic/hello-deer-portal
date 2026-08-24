<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Core\Exceptions\ReadOnlyModelException;
use Modules\Entry\Models\Department;

/**
 * pb_departments is an externally owned table — Department must
 * refuse every write path outright, not just decline to offer one.
 * See Modules\Core\Concerns\ReadOnlyModel and docs/external-tables.md.
 */
test('->save() throws', function (): void {
    $department = Department::factory()->createRaw();

    $department->description = 'Changed';

    expect(fn () => $department->save())->toThrow(ReadOnlyModelException::class);
});

test('->update() throws', function (): void {
    $department = Department::factory()->createRaw();

    expect(fn () => $department->update(['description' => 'Changed']))->toThrow(ReadOnlyModelException::class);
});

test('->delete() throws', function (): void {
    $department = Department::factory()->createRaw();

    expect(fn () => $department->delete())->toThrow(ReadOnlyModelException::class);
});

test('->forceDelete() throws', function (): void {
    $department = Department::factory()->createRaw();

    expect(fn () => $department->forceDelete())->toThrow(ReadOnlyModelException::class);
});

test('::create() throws', function (): void {
    expect(fn () => Department::create(['department_number' => '999999', 'description' => 'New']))
        ->toThrow(ReadOnlyModelException::class);
});

test('::forceCreate() throws', function (): void {
    expect(fn () => Department::forceCreate(['department_number' => '999999', 'description' => 'New']))
        ->toThrow(ReadOnlyModelException::class);
});

test('a bulk ->update() via ::query() throws', function (): void {
    Department::factory()->createRaw();

    expect(fn () => Department::query()->update(['description' => 'Changed']))->toThrow(ReadOnlyModelException::class);
});

test('a bulk ->delete() via ::query() throws', function (): void {
    Department::factory()->createRaw();

    expect(fn () => Department::query()->delete())->toThrow(ReadOnlyModelException::class);
});

test('::query()->insert() throws', function (): void {
    expect(fn () => Department::query()->insert(['department_number' => '999999', 'description' => 'New']))
        ->toThrow(ReadOnlyModelException::class);
});

test('::query()->truncate() throws', function (): void {
    expect(fn () => Department::query()->truncate())->toThrow(ReadOnlyModelException::class);
});

test('a write reaching the query builder directly is still blocked, not just the Eloquent-level call', function (): void {
    // Confirms the guard lives at the query-builder level, not only on
    // the model instance — DB::table() bypassing the model entirely is
    // the one write path ReadOnlyModel deliberately does NOT block
    // (and can't: it's how a factory legitimately seeds test rows, see
    // DepartmentFactory::createRaw()), so this asserts the *opposite*
    // boundary: going through Department::query() still throws even
    // though going through DB::table('pb_departments') directly does not.
    expect(fn () => Department::query()->insert(['department_number' => '888888', 'description' => 'Blocked']))
        ->toThrow(ReadOnlyModelException::class);

    DB::table('pb_departments')->insert(['department_number' => '888888', 'description' => 'Allowed']);

    expect(Department::query()->find('888888'))->not->toBeNull();
});
