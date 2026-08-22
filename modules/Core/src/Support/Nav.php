<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * The bottom nav (mobile) / sidebar (desktop) in Core's layout renders
 * whatever's registered here — it doesn't know about any module by name.
 * Modules register their own entries via the $navItems property on their
 * ModuleServiceProvider; Core's layout never needs editing to add one.
 */
final class Nav
{
    /**
     * @var array<int, array{label: string, route: string, icon: string}>
     */
    private static array $items = [];

    public static function register(string $label, string $route, string $icon = ''): void
    {
        self::$items[] = ['label' => $label, 'route' => $route, 'icon' => $icon];
    }

    /**
     * @return array<int, array{label: string, route: string, icon: string}>
     */
    public static function items(): array
    {
        return self::$items;
    }
}
