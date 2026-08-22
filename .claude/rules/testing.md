---
paths: "**/tests/**/*.php"
---

# Testing conventions

- Pest, not PHPUnit classes. `test('description', function (): void { ... })`,
  `expect(...)`, `$this->actingAs(...)` (not the bare `actingAs()` helper
  — Pest's `Pest\Laravel\*` global functions aren't reliably resolvable
  from every test file location in this project; use the TestCase method
  via `$this->` instead).
- A module's tests live in `modules/{Name}/tests/Feature` and
  `modules/{Name}/tests/Unit` — `php artisan test` picks these up
  automatically (see `phpunit.xml`'s wildcard testsuite directories and
  `tests/Pest.php`'s glob-based binding). Don't create a per-module
  `Pest.php` — the root `tests/Pest.php` already covers every module.
- `RefreshDatabase` is applied globally (root `tests/Pest.php`) — every
  test gets a fresh migrated schema, no per-file opt-in needed.
- Core's own tests can't depend on Demo (or any other module) — Demo is
  meant to be deleted once someone's seen the pattern. If a Core test
  needs a model to prove trait behavior (e.g. `BelongsToStore`), define a
  throwaway fixture model inline in the test file with its own
  `Schema::create()`/`dropIfExists()` in `beforeEach`/`afterEach`, the way
  `modules/Core/tests/Unit/BelongsToStoreScopeTest.php` does.
- A feature test that hits a resource route needs `Route::resource(...)`'s
  parameter name to match the controller's type-hinted parameter name —
  add `->parameters(['items' => 'demoItem'])` (or whatever the controller
  expects) rather than renaming the controller parameter to match the
  URI segment.
- Don't assert `Route::has($name)` or call `route($name)` for a route
  registered *during the test itself* (e.g. after dynamically registering
  a module's service provider) — Laravel only refreshes its route
  name-lookup table on first dispatch, so a same-request, late-bound name
  isn't resolvable by name yet. Hit the literal URI instead
  (`$this->get('/module-prefix')`), the way
  `modules/Core/tests/Feature/ModuleDiscoveryTest.php` does.
- Test money exactness with real edge cases (a value that needs rounding,
  not just one that divides evenly) — see
  `modules/Core/tests/Unit/MoneyTest.php` and `FuelValueObjectsTest.php`
  for the pattern.
