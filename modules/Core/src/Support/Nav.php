<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;

/**
 * The bottom nav (mobile) / sidebar (desktop) in Core's layout renders
 * whatever's registered here — it doesn't know about any module by name.
 * Modules register their own entries via the $navItems property on their
 * ModuleServiceProvider; Core's layout never needs editing to add one.
 */
final class Nav
{
    /**
     * @var array<int, array{label: string, route: string, icon: string, ability: string}>
     */
    private static array $items = [];

    public static function register(string $label, string $route, string $ability, string $icon = ''): void
    {
        self::$items[] = ['label' => $label, 'route' => $route, 'icon' => $icon, 'ability' => $ability];
    }

    /**
     * @return array<int, array{label: string, route: string, icon: string, ability: string}>
     */
    public static function items(): array
    {
        return self::$items;
    }

    /**
     * Every registered item the given user is allowed to see, filtered by
     * ability — never a direct role comparison. Layout components call
     * this instead of items() directly, so nav filters by ability, not
     * role (see .claude/rules/authorization.md).
     *
     * @return array<int, array{label: string, route: string, icon: string, ability: string}>
     */
    public static function visibleItems(?Authenticatable $user): array
    {
        return array_values(array_filter(
            self::$items,
            static fn (array $item): bool => Gate::forUser($user)->allows($item['ability']),
        ));
    }

    /**
     * Clears registered items — called once, as the very first line of
     * CoreServiceProvider::boot() (Core always boots first). Without
     * this, Laravel's TestCase rebuilds a fresh Application (re-running
     * every provider's register()/boot()) for every single Pest test,
     * but this class-static array survives that rebuild within the same
     * PHP process — nav registrations would otherwise silently
     * accumulate duplicates across the whole test suite.
     */
    public static function reset(): void
    {
        self::$items = [];
    }
}
