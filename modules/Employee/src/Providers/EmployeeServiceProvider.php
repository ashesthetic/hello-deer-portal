<?php

declare(strict_types=1);

namespace Modules\Employee\Providers;

use Modules\Core\Support\ModuleServiceProvider;
use Modules\Employee\Contracts\ScheduleHoursReader;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Policies\SchedulePolicy;
use Modules\Employee\Repositories\ScheduleHoursRepository;

final class EmployeeServiceProvider extends ModuleServiceProvider
{
    /**
     * config/schedule.php merges under the 'schedule' config key, not
     * 'employee' — the brief's own config keys are all
     * config('schedule.*'), and ModuleServiceProvider::registerConfig()
     * only ever merges config/{module-slug}.php ("employee.php") under
     * the module's own slug. This is a second, explicit merge alongside
     * the inherited one, so config/schedule.php still lives inside (and
     * is deleted along with) this module rather than living loose in
     * the app's root config/ directory.
     */
    public function register(): void
    {
        $this->mergeConfigFrom($this->modulePath('config/schedule.php'), 'schedule');

        $this->app->bind(ScheduleHoursReader::class, ScheduleHoursRepository::class);
    }

    protected function moduleName(): string
    {
        return 'Employee';
    }

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        Schedule::class => SchedulePolicy::class,
    ];

    /**
     * Parent 'employee' has no page of its own (route: null) — a pure
     * grouping node, same shape as Entry's own parent item. 'Schedule'
     * is its one child today; Availability/Time Clock (per CLAUDE.md's
     * "Schedule is its first feature") will join it later.
     *
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'employee', 'label' => 'Employee', 'route' => null, 'icon' => 'user-group'],
        ['key' => 'employee.schedule', 'label' => 'Schedule', 'route' => 'employee.schedules.index', 'parent' => 'employee', 'icon' => 'calendar-days', 'ability' => 'view-schedule'],
    ];
}
