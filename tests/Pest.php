<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| One binding covers every test, including every module's — the app's own
| tests/Feature and tests/Unit, plus each module's own tests directory,
| discovered by glob() so this file never needs editing when a module
| is added.
|
*/

// base_path() isn't safe here yet — Pest.php loads before the app boots —
// so this is resolved relative to this file's own location instead.
$moduleTestDirectories = glob(__DIR__.'/../modules/*/tests') ?: [];

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in(__DIR__, ...$moduleTestDirectories);

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
