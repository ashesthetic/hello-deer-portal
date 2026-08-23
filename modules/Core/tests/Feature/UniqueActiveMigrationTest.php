<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\SoftDeletes;

/**
 * Proves Blueprint::uniqueActive() (registered in CoreServiceProvider)
 * against this app's real database engines — MySQL locally/in production,
 * SQLite here (see phpunit.xml) — not just the design's own local spike.
 * See .claude/rules/soft-deletes.md.
 */
final class UniqueActiveMigrationTestWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'unique_active_migration_test_widgets';

    protected $fillable = ['email'];
}

beforeEach(function (): void {
    Schema::create('unique_active_migration_test_widgets', function ($table): void {
        $table->id();
        $table->string('email');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
        $table->uniqueActive('email');
    });
});

afterEach(function (): void {
    Schema::dropIfExists('unique_active_migration_test_widgets');
});

test('two active rows with the same value collide', function (): void {
    UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']);

    expect(fn () => UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']))
        ->toThrow(QueryException::class);
});

test('a trashed row does not block reusing its value for a new active row', function (): void {
    $trashed = UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']);
    $trashed->delete();

    $new = UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']);

    expect($new->exists)->toBeTrue();
});

test('two independently-trashed rows can share the same value', function (): void {
    $first = UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']);
    $first->delete();

    $second = UniqueActiveMigrationTestWidget::query()->create(['email' => 'a@example.com']);
    $second->delete();

    expect(UniqueActiveMigrationTestWidget::withTrashed()->count())->toBe(2);
});
