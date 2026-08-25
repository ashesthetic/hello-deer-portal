<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Providers;

use Modules\Core\Support\ModuleServiceProvider;
use Modules\FuelVolume\Contracts\FuelVolumeReader;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Policies\FuelVolumeEntryPolicy;
use Modules\FuelVolume\Repositories\FuelVolumeEntryReader;

final class FuelVolumeServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FuelVolumeReader::class, FuelVolumeEntryReader::class);
    }

    protected function moduleName(): string
    {
        return 'FuelVolume';
    }

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        FuelVolumeEntry::class => FuelVolumeEntryPolicy::class,
    ];

    /**
     * Nested under 'entry' (Entry's own parent item) — a daily entry
     * activity, alongside Daily Data and Sections. 'entry' is guaranteed
     * registered first: ModuleManager sorts modules by priority then
     * name, both Entry and FuelVolume are priority 100, and "Entry" <
     * "FuelVolume" alphabetically — see .claude/rules/navigation.md's
     * "parent must be registered before its children" rule.
     *
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'entry.fuel-volume', 'label' => 'Fuel Volume', 'route' => 'fuel-volume.entries.index', 'parent' => 'entry', 'icon' => 'beaker', 'ability' => 'view-fuel-volume'],
    ];
}
