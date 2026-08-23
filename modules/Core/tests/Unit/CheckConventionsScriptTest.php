<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * scripts/check-conventions.sh runs `git grep` (tracked/staged files
 * only — confirmed: an untracked file in the real working tree isn't
 * seen at all) scoped to app/modules/config under the repo root.
 * Exercising it means giving it its own tiny, throwaway git repo with
 * that same shape — staging a fixture into *this* project's real git
 * index would be invasive and could collide with the user's own staged
 * work.
 */
function checkConventionsGuardRepo(): string
{
    $repo = sys_get_temp_dir().'/check-conventions-guard-test-'.Str::random(8);

    mkdir($repo);
    mkdir("{$repo}/app");
    mkdir("{$repo}/modules");
    mkdir("{$repo}/config");
    mkdir("{$repo}/scripts");

    copy(base_path('scripts/check-conventions.sh'), "{$repo}/scripts/check-conventions.sh");

    Process::path($repo)->run('git init -q');
    Process::path($repo)->run(['git', 'config', 'user.email', 'test@example.com']);
    Process::path($repo)->run(['git', 'config', 'user.name', 'Test']);

    return $repo;
}

function checkConventionsGuardCommit(string $repo, string $offenderContents): int
{
    file_put_contents("{$repo}/app/Offender.php", $offenderContents);
    Process::path($repo)->run('git add -A');
    Process::path($repo)->run(['git', 'commit', '-q', '-m', 'fixture']);

    return Process::path($repo)->run('bash scripts/check-conventions.sh')->exitCode();
}

test('the guard script fails on a bulk ->update() and passes with a reasoned ignore comment', function (): void {
    $repo = checkConventionsGuardRepo();

    try {
        $failingExitCode = checkConventionsGuardCommit(
            $repo,
            "<?php\n\$x = Foo::query()->where('a', 1)->update(['b' => 2]);\n"
        );
        expect($failingExitCode)->not->toBe(0);

        $passingExitCode = checkConventionsGuardCommit(
            $repo,
            "<?php\n\$x = Foo::query()->where('a', 1)->update(['b' => 2]); // check-conventions-ignore: legacy batch fix, reviewed\n"
        );
        expect($passingExitCode)->toBe(0);

        // The bare token (no reason) is accepted for the older
        // role-comparison checks, but NOT for this one — "no empty
        // exclusions" for something that can blow a hole in the audit
        // trail.
        $bareTokenExitCode = checkConventionsGuardCommit(
            $repo,
            "<?php\n\$x = Foo::query()->where('a', 1)->update(['b' => 2]); // check-conventions-ignore\n"
        );
        expect($bareTokenExitCode)->not->toBe(0);
    } finally {
        Process::run(['rm', '-rf', $repo]);
    }
});
