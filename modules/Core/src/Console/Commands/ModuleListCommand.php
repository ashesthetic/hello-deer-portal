<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\ModuleManager;

final class ModuleListCommand extends Command
{
    protected $signature = 'module:list';

    protected $description = 'List every module and its enabled/priority state';

    public function handle(ModuleManager $manager): int
    {
        $rows = array_map(
            static fn (array $module): array => [
                $module['name'],
                $module['enabled'] ? '<fg=green>enabled</>' : '<fg=red>disabled</>',
                (string) $module['priority'],
                $module['description'] ?? '',
            ],
            $manager->all()
        );

        $this->table(['Module', 'Status', 'Priority', 'Description'], $rows);

        return self::SUCCESS;
    }
}
