<?php

declare(strict_types=1);

namespace Modules\Demo\Providers;

use Modules\Core\Support\ModuleServiceProvider;
use Modules\Demo\Models\DemoExpense;
use Modules\Demo\Models\DemoItem;
use Modules\Demo\Policies\DemoExpensePolicy;
use Modules\Demo\Policies\DemoItemPolicy;

final class DemoServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        DemoItem::class => DemoItemPolicy::class,
        DemoExpense::class => DemoExpensePolicy::class,
    ];

    /**
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'demo.items', 'label' => 'Demo Items', 'route' => 'demo.items.index', 'icon' => 'cube', 'ability' => 'demo.view-items'],
        ['key' => 'demo.expenses', 'label' => 'Demo Expenses', 'route' => 'demo.expenses.index', 'icon' => 'receipt-percent', 'ability' => 'demo.view-expenses'],
    ];

    protected function moduleName(): string
    {
        return 'Demo';
    }
}
