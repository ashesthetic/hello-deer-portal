<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\ModuleManager;

final class ModuleCacheCommand extends Command
{
    protected $signature = 'module:cache';

    protected $description = 'Cache the module manifest so production skips the filesystem scan';

    public function handle(ModuleManager $manager): int
    {
        $manager->cache();

        $this->components->info('Module manifest cached at bootstrap/cache/modules.php.');

        return self::SUCCESS;
    }
}
