<?php

declare(strict_types=1);

/**
 * audit:coverage globs real .php files on disk (there's no model
 * registry/classmap to consult) — this is the one test in the auditing
 * suite that can't use a pure in-memory Schema::create() fixture; it
 * writes a genuine throwaway model file into modules/Core/src/Models/
 * for the duration of the test and deletes it afterward. Two separate
 * fixture classes, not one file edited in place, because PHP can't
 * redeclare a class once it's been autoloaded in this process — the
 * custom module autoloader (modules/Core/bootstrap-autoload.php) does a
 * live is_file() check per class, so a freshly-written file is
 * discoverable immediately, but a *rewritten* one under an
 * already-loaded class name would not be.
 */
function auditCoverageFixturePath(string $className): string
{
    return base_path("modules/Core/src/Models/{$className}.php");
}

afterEach(function (): void {
    @unlink(auditCoverageFixturePath('AuditCoverageTestUnclassifiedFixture'));
    @unlink(auditCoverageFixturePath('AuditCoverageTestClassifiedFixture'));
});

test('audit:coverage --check fails when an unclassified model exists', function (): void {
    $path = auditCoverageFixturePath('AuditCoverageTestUnclassifiedFixture');

    file_put_contents($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Modules\Core\Models;

        final class AuditCoverageTestUnclassifiedFixture extends Model
        {
            protected $table = 'audit_coverage_test_unclassified_fixtures';
        }

        PHP);

    $this->artisan('audit:coverage', ['--check' => true])->assertFailed();
});

test('audit:coverage --check passes once a model is classified', function (): void {
    // The unclassified fixture from the previous test may still be on
    // disk if this test runs in isolation — remove it so this run's
    // --check reflects only what this test itself sets up.
    @unlink(auditCoverageFixturePath('AuditCoverageTestUnclassifiedFixture'));

    $path = auditCoverageFixturePath('AuditCoverageTestClassifiedFixture');

    file_put_contents($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Modules\Core\Models;

        use Modules\Core\Attributes\Audited;
        use Modules\Core\Enums\AuditTier;

        #[Audited(AuditTier::Reference)]
        final class AuditCoverageTestClassifiedFixture extends Model
        {
            protected $table = 'audit_coverage_test_classified_fixtures';
        }

        PHP);

    $this->artisan('audit:coverage', ['--check' => true])->assertSuccessful();
});
