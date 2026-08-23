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
     * @var array<int, array{label: string, route: string, ability: string, icon?: string}>
     */
    protected array $navItems = [
        ['label' => 'Demo Items', 'route' => 'demo.items.index', 'icon' => 'box', 'ability' => 'demo.view-items'],
        ['label' => 'Demo Expenses', 'route' => 'demo.expenses.index', 'icon' => 'receipt', 'ability' => 'demo.view-expenses'],
    ];

    protected function moduleName(): string
    {
        return 'Demo';
    }
}
