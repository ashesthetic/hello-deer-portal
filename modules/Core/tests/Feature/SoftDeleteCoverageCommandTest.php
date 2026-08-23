<?php

declare(strict_types=1);
use Modules\Core\Attributes\NotSoftDeleted;

/**
 * softdelete:coverage globs real .php files on disk (same mechanism as
 * audit:coverage, via Modules\Core\Support\ModelDiscovery) — writes a
 * genuine throwaway model file into modules/Core/src/Models/ for the
 * duration of the test and deletes it afterward. See
 * modules/Core/tests/Feature/AuditCoverageCommandTest.php for why this
 * can't be a pure in-memory Schema::create() fixture.
 */
function softDeleteCoverageFixturePath(string $className): string
{
    return base_path("modules/Core/src/Models/{$className}.php");
}

afterEach(function (): void {
    @unlink(softDeleteCoverageFixturePath('SoftDeleteCoverageTestMissingFixture'));
    @unlink(softDeleteCoverageFixturePath('SoftDeleteCoverageTestCompliantFixture'));
    @unlink(softDeleteCoverageFixturePath('SoftDeleteCoverageTestOptedOutFixture'));
});

test('softdelete:coverage --check fails when a model has no SoftDeletes', function (): void {
    $path = softDeleteCoverageFixturePath('SoftDeleteCoverageTestMissingFixture');

    file_put_contents($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Modules\Core\Models;

        final class SoftDeleteCoverageTestMissingFixture extends Model
        {
            protected $table = 'soft_delete_coverage_test_missing_fixtures';
        }

        PHP);

    $this->artisan('softdelete:coverage', ['--check' => true])->assertFailed();
});

test('softdelete:coverage --check passes once a model uses the trait', function (): void {
    @unlink(softDeleteCoverageFixturePath('SoftDeleteCoverageTestMissingFixture'));

    $path = softDeleteCoverageFixturePath('SoftDeleteCoverageTestCompliantFixture');

    file_put_contents($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Modules\Core\Models;

        use Modules\Core\Concerns\SoftDeletes;

        final class SoftDeleteCoverageTestCompliantFixture extends Model
        {
            use SoftDeletes;

            protected $table = 'soft_delete_coverage_test_compliant_fixtures';
        }

        PHP);

    $this->artisan('softdelete:coverage', ['--check' => true])->assertSuccessful();
});

test('softdelete:coverage --check passes for a reasoned #[NotSoftDeleted] exception', function (): void {
    @unlink(softDeleteCoverageFixturePath('SoftDeleteCoverageTestMissingFixture'));

    $path = softDeleteCoverageFixturePath('SoftDeleteCoverageTestOptedOutFixture');

    file_put_contents($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Modules\Core\Models;

        use Modules\Core\Attributes\NotSoftDeleted;

        #[NotSoftDeleted('Pivot-style fixture — no real records, no restore story needed.')]
        final class SoftDeleteCoverageTestOptedOutFixture extends Model
        {
            protected $table = 'soft_delete_coverage_test_opted_out_fixtures';
        }

        PHP);

    $this->artisan('softdelete:coverage', ['--check' => true])->assertSuccessful();
});

test('#[NotSoftDeleted] requires a non-empty reason', function (): void {
    expect(fn () => new NotSoftDeleted(''))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => new NotSoftDeleted('   '))
        ->toThrow(InvalidArgumentException::class);
});
