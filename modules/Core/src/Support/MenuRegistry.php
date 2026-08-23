<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use LogicException;
use Modules\Core\Enums\Role;
use Modules\Core\ModuleManager;

/**
 * The bottom nav (mobile) / sidebar (desktop) in Core's layout renders
 * whatever's registered here — it doesn't know about any module by name.
 * Modules register their own entries via the $navItems property on their
 * ModuleServiceProvider; Core's layout never needs editing to add one.
 *
 * Supersedes the old flat Nav class: this one supports two levels of
 * nesting, ability-filtered visibility (never role-filtered directly —
 * see .claude/rules/authorization.md), and a resolved tree cached per
 * Role (not per user — see resolveForRole()). See
 * .claude/rules/navigation.md for the full convention.
 */
final class MenuRegistry
{
    private const MAX_DEPTH = 2;

    /**
     * @var array<string, array{key: string, label: string, route: string|null, parent: string|null, icon: string, ability: string|null, order: int, depth: int}>
     */
    private static array $items = [];

    /**
     * In-process memo of resolveForRole() results, separate from the
     * persistent Cache — cleared by reset() (per-request/per-test), while
     * the Cache entries survive until invalidate() is called (deploy
     * time). Avoids repeat Cache round-trips within one request: the
     * layout, breadcrumbs, and active-state checks all call
     * resolveForRole() for the same role.
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $resolved = [];

    /**
     * @param  string  $key  Unique across the whole app, dotted for a child
     *                       (e.g. "entry.daily-data"). Two items sharing a
     *                       key is a registration bug, not a valid state.
     * @param  string|null  $route  Route name, or null for a pure grouping
     *                              parent with no page of its own (e.g. "Entry" —
     *                              an Alpine disclosure on desktop, a link to the
     *                              generic children sub-page on mobile).
     * @param  string|null  $parent  Another item's key, already registered
     *                               (parent-before-child registration order is
     *                               required — see .claude/rules/navigation.md).
     *                               Null for a root/top-level item.
     * @param  string|null  $ability  A Gate ability name. Must resolve to a
     *                                plain Role requirement in config('abilities')/
     *                                config("{module}.abilities") — an array-callable
     *                                (record-level) ability throws the first time
     *                                the tree is resolved, since nav items are
     *                                evaluated per-Role with no live user/record.
     *                                Null means always visible (still subject to
     *                                the "parent with all children hidden" rule).
     * @param  int  $order  Sequences items within their level. Leave gaps
     *                      (10, 20, 30…) so later insertions don't require
     *                      renumbering.
     */
    public static function register(
        string $key,
        string $label,
        ?string $route,
        ?string $parent = null,
        string $icon = '',
        ?string $ability = null,
        int $order = 100,
    ): void {
        if (isset(self::$items[$key])) {
            throw new LogicException("Menu item '{$key}' is already registered — two items must never share a key.");
        }

        $depth = 1;

        if ($parent !== null) {
            if (! isset(self::$items[$parent])) {
                throw new LogicException("Menu item '{$key}' declares parent '{$parent}', but '{$parent}' isn't registered yet — register a parent before its children.");
            }

            $depth = self::$items[$parent]['depth'] + 1;

            if ($depth > self::MAX_DEPTH) {
                throw new LogicException(
                    "Menu item '{$key}': navigation supports at most ".self::MAX_DEPTH.
                    " levels of nesting (parent > child). '{$parent}' is already a level-".self::$items[$parent]['depth']." item — it can't take its own children."
                );
            }
        }

        self::$items[$key] = [
            'key' => $key,
            'label' => $label,
            'route' => $route,
            'parent' => $parent,
            'icon' => $icon,
            'ability' => $ability,
            'order' => $order,
            'depth' => $depth,
        ];
    }

    /**
     * Every registered item the given user is allowed to see, as a
     * two-level tree (children nested under 'children' on each root node).
     * Delegates entirely to resolveForRole() — no per-user filtering step,
     * since an ability used on a nav item is guaranteed (validated at
     * resolve time) to be a plain Role requirement, not a record-level
     * check.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(?Authenticatable $user): array
    {
        if ($user === null) {
            return [];
        }

        // Not property_exists() — role is an Eloquent-cast magic
        // attribute, not a declared PHP property, so that check always
        // fails and silently hides every item from every logged-in user.
        $role = $user->role ?? null;

        return $role instanceof Role ? self::resolveForRole($role) : [];
    }

    /**
     * The resolved, ability-filtered, ordered tree for a given role —
     * cached per Role (not per user: an ability used on a nav item is
     * always a Role-floor check, so the result is identical for every
     * user sharing that role). Invalidated on deploy via
     * `php artisan module:clear` (and rewarmed by `module:cache`) — see
     * .claude/rules/navigation.md.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function resolveForRole(Role $role): array
    {
        if (isset(self::$resolved[$role->value])) {
            return self::$resolved[$role->value];
        }

        $tree = Cache::rememberForever(
            self::cacheKey($role),
            static fn (): array => self::build($role),
        );

        return self::$resolved[$role->value] = $tree;
    }

    /**
     * Clears every role's persistent cache entry — call after any change
     * to what a module registers, i.e. on deploy. `php artisan
     * module:clear` already does this; `php artisan module:cache`
     * rewarms all four roles immediately after.
     */
    public static function invalidate(): void
    {
        foreach (Role::cases() as $role) {
            Cache::forget(self::cacheKey($role));
        }
    }

    /**
     * True if $item's own route is the current request's route.
     *
     * @param  array<string, mixed>  $item
     */
    public static function isActive(array $item): bool
    {
        return $item['route'] !== null && request()->routeIs($item['route']);
    }

    /**
     * True if $item isn't itself active but a descendant is — what keeps
     * a parent's sidebar section expanded/highlighted while a child route
     * is open.
     *
     * @param  array<string, mixed>  $item
     */
    public static function isAncestorActive(array $item): bool
    {
        foreach ($item['children'] ?? [] as $child) {
            if (self::isActive($child) || self::isAncestorActive($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Root → … → current item, derived from the tree — never hand-built
     * per page. Empty if $routeName doesn't match anything visible to
     * $role (a guest, or a route with no menu entry at all).
     *
     * @return array<int, array{key: string, label: string, route: string|null}>
     */
    public static function breadcrumbs(?string $routeName, Role $role): array
    {
        if ($routeName === null) {
            return [];
        }

        $flat = self::flatten(self::resolveForRole($role));

        $current = null;

        foreach ($flat as $item) {
            if ($item['route'] === $routeName) {
                $current = $item;
                break;
            }
        }

        if ($current === null) {
            return [];
        }

        $trail = [];

        while ($current !== null) {
            array_unshift($trail, ['key' => $current['key'], 'label' => $current['label'], 'route' => $current['route']]);
            $current = $current['parent'] !== null ? ($flat[$current['parent']] ?? null) : null;
        }

        return $trail;
    }

    /**
     * Clears registered items and the in-process resolve memo — called
     * once, as the first line of CoreServiceProvider::register() (NOT
     * boot() — see that method's docblock for why: Core's own module
     * discovery means other modules actually boot before Core does,
     * so resetting in boot() would wipe out nav items they'd already
     * registered). Without this, Laravel's TestCase rebuilds a fresh
     * Application (re-running every provider's register()/boot()) for
     * every single Pest test, but this class-static array survives that
     * rebuild within the same PHP process — registrations would
     * otherwise silently accumulate/duplicate across the whole test
     * suite. Does NOT touch the persistent Cache — that's a separate,
     * deploy-lifetime layer, cleared only by invalidate().
     */
    public static function reset(): void
    {
        self::$items = [];
        self::$resolved = [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function build(Role $role): array
    {
        $abilities = self::mergedAbilities();

        $roots = array_values(array_filter(self::$items, static fn (array $item): bool => $item['parent'] === null));

        $tree = [];

        foreach ($roots as $item) {
            $node = self::buildNode($item, $role, $abilities);

            if ($node !== null) {
                $tree[] = $node;
            }
        }

        usort($tree, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $tree;
    }

    /**
     * @param  array{key: string, label: string, route: string|null, parent: string|null, icon: string, ability: string|null, order: int, depth: int}  $item
     * @param  array<string, mixed>  $abilities
     * @return array<string, mixed>|null
     */
    private static function buildNode(array $item, Role $role, array $abilities): ?array
    {
        if (! self::passesAbility($item, $role, $abilities)) {
            return null;
        }

        $childItems = array_values(array_filter(self::$items, static fn (array $candidate): bool => $candidate['parent'] === $item['key']));

        $children = [];

        foreach ($childItems as $childItem) {
            $childNode = self::buildNode($childItem, $role, $abilities);

            if ($childNode !== null) {
                $children[] = $childNode;
            }
        }

        // A parent with at least one *registered* child but zero visible
        // children is hidden entirely — a genuine leaf (no children ever
        // registered) is unaffected by this rule.
        if ($childItems !== [] && $children === []) {
            return null;
        }

        usort($children, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return [...$item, 'children' => $children];
    }

    /**
     * @param  array{ability: string|null, key: string, ...}  $item
     * @param  array<string, mixed>  $abilities
     */
    private static function passesAbility(array $item, Role $role, array $abilities): bool
    {
        if ($item['ability'] === null) {
            return true;
        }

        if (! array_key_exists($item['ability'], $abilities)) {
            throw new LogicException("Menu item '{$item['key']}' declares ability '{$item['ability']}', which isn't registered in config('abilities') or any enabled module's config.");
        }

        $requirement = $abilities[$item['ability']];

        if ($requirement instanceof Role) {
            return $role->atLeast($requirement);
        }

        throw new LogicException(
            "Menu item '{$item['key']}': ability '{$item['ability']}' is a record-level ability (an array-callable requirement) and can't be used on a nav item — ".
            'nav items are evaluated per-Role, with no live user or record to check against. Use a plain Role-floor ability instead.'
        );
    }

    /**
     * config('abilities') merged with every enabled module's own
     * config("{slug}.abilities", []) — the same small loop
     * CoreServiceProvider::registerAbilityGates() runs to register real
     * Gates, duplicated here rather than shared because this reads the
     * *requirement* (Role|array-callable), not a resolved boolean Gate.
     *
     * @return array<string, mixed>
     */
    private static function mergedAbilities(): array
    {
        $abilities = config('abilities', []);

        foreach (app(ModuleManager::class)->enabled() as $module) {
            $slug = Str::kebab($module['name']);
            $abilities = array_merge($abilities, config("{$slug}.abilities", []));
        }

        return $abilities;
    }

    /**
     * @param  array<int, array<string, mixed>>  $tree
     * @return array<string, array<string, mixed>>
     */
    private static function flatten(array $tree): array
    {
        $flat = [];

        foreach ($tree as $item) {
            $children = $item['children'] ?? [];
            unset($item['children']);
            $flat[$item['key']] = $item;
            $flat = [...$flat, ...self::flatten($children)];
        }

        return $flat;
    }

    private static function cacheKey(Role $role): string
    {
        return "menu:tree:{$role->value}";
    }
}
