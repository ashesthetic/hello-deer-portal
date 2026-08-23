<?php

declare(strict_types=1);

namespace Modules\Entry\Providers;

use Modules\Core\Support\ModuleServiceProvider;

final class EntryServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Entry';
    }

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        // \Modules\Entry\Models\Example::class => \Modules\Entry\Policies\ExamplePolicy::class,
    ];

    /**
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        // A pure grouping node — no route, no ability of its own. Hidden
        // automatically if 'entry.daily-data' (its only child) is hidden.
        ['key' => 'entry', 'label' => 'Entry', 'route' => null, 'icon' => 'clipboard-document-list'],
        ['key' => 'entry.daily-data', 'label' => 'Daily Data', 'route' => 'entry.daily-data', 'parent' => 'entry', 'icon' => 'calendar-days', 'ability' => 'view-daily-entry'],
    ];
}
