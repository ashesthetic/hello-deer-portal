<?php

declare(strict_types=1);

namespace Modules\Paystubs\Providers;

use Modules\Core\Support\ModuleServiceProvider;

final class PaystubsServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Paystubs';
    }

    /**
     * No per-record Policy anywhere in this module — every check is
     * the plain paystubs.view/paystubs.generate/paystubs.void ability
     * (config/paystubs.php), with no record-level nuance beyond
     * BelongsToStore's own scoping. See PaystubController's and
     * GenerateController's own docblocks.
     *
     * @var array<class-string, class-string>
     */
    protected array $policies = [];

    /**
     * Both children of Employee's own 'employee' root item, not a
     * third-level "Paystubs" grouping node under it — .claude/rules/
     * navigation.md caps nav depth at two levels, so "Employee ->
     * Paystubs -> {All Paystubs, Generate Paystubs}" is two *sibling*
     * children of Employee, not a three-level chain. Cross-module
     * parenting under another module's own root key is already
     * precedented (Modules\WorkHours nests under Entry's 'entry' the
     * same way) — registration order is guaranteed by
     * ModuleManager's priority-then-name sort: "Employee" < "Paystubs"
     * alphabetically, both priority 100, so Employee's own root item
     * is always registered first.
     *
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'employee.all-paystubs', 'label' => 'All Paystubs', 'route' => 'paystubs.index', 'parent' => 'employee', 'icon' => 'banknotes', 'ability' => 'paystubs.view'],
        ['key' => 'employee.generate-paystubs', 'label' => 'Generate Paystubs', 'route' => 'paystubs.generate.index', 'parent' => 'employee', 'icon' => 'document-plus', 'ability' => 'paystubs.generate'],
    ];
}
