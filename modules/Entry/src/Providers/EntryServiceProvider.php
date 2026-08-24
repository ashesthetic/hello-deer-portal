<?php

declare(strict_types=1);

namespace Modules\Entry\Providers;

use Modules\Core\Support\ModuleServiceProvider;
use Modules\Entry\Console\Commands\CheckSectionDepartmentOrphansCommand;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Repositories\DepartmentRepository;

final class EntryServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DepartmentRepositoryContract::class, DepartmentRepository::class);
    }

    /**
     * Only override needed: registering sections:check-orphans — the
     * base ModuleServiceProvider::boot() has no console-command
     * discovery of its own (see Core's own boot(), the one other
     * provider that registers commands, for the same pattern).
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckSectionDepartmentOrphansCommand::class,
            ]);
        }
    }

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
        ['key' => 'entry.daily-data', 'label' => 'Daily Data', 'route' => 'entry.daily-data.index', 'parent' => 'entry', 'icon' => 'calendar-days', 'ability' => 'view-daily-data'],
        ['key' => 'entry.sections', 'label' => 'Sections', 'route' => 'entry.sections.index', 'parent' => 'entry', 'icon' => 'squares-2x2', 'ability' => 'manage-sections'],
    ];
}
