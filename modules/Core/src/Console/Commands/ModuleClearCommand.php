<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\ModuleManager;

final class ModuleClearCommand extends Command
{
    protected $signature = 'module:clear';

    protected $description = 'Clear the cached module manifest';

    public function handle(ModuleManager $manager): int
    {
        $manager->clearCache();

        $this->components->info('Module manifest cache cleared.');

        return self::SUCCESS;
    }
}
