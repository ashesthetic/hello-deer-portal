<?php

declare(strict_types=1);

namespace Modules\WorkHours\Providers;

use Modules\Core\Support\ModuleServiceProvider;
use Modules\WorkHours\Contracts\PaystubHoursReader;
use Modules\WorkHours\Models\WorkHour;
use Modules\WorkHours\Policies\WorkHourPolicy;
use Modules\WorkHours\Repositories\PaystubHoursRepository;

final class WorkHoursServiceProvider extends ModuleServiceProvider
{
    /**
     * The published seam Modules\Paystubs depends on — see
     * PaystubHoursReader's own docblock.
     */
    public function register(): void
    {
        $this->app->bind(PaystubHoursReader::class, PaystubHoursRepository::class);
    }

    protected function moduleName(): string
    {
        return 'WorkHours';
    }

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        WorkHour::class => WorkHourPolicy::class,
    ];

    /**
     * Nested under 'entry' (Entry's own parent item) — sits alongside
     * Daily Data and Fuel Volume, not under Employee, even though its
     * data originates from the Employee schedule (see root CLAUDE.md).
     * 'entry' is guaranteed registered first: ModuleManager sorts
     * modules by priority then name, both Entry and WorkHours are
     * priority 100, and "Entry" < "WorkHours" alphabetically — same
     * ordering guarantee FuelVolume's own $navItems docblock documents.
     *
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'entry.work-hours', 'label' => 'Work Hours', 'route' => 'work-hours.index', 'parent' => 'entry', 'icon' => 'clock', 'ability' => 'view-work-hours'],
    ];
}
