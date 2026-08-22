<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\ModuleManager;
use Modules\Core\Support\ModuleManifest;

final class ModuleEnableCommand extends Command
{
    protected $signature = 'module:enable {name}';

    protected $description = 'Enable a module';

    public function handle(ModuleManager $manager): int
    {
        $result = ModuleManifest::toggle($manager, (string) $this->argument('name'), enabled: true);

        if ($result['cacheRefreshed']) {
            $this->components->info('Module cache refreshed.');
        }

        if (! $result['success']) {
            $this->components->error($result['message']);

            return self::FAILURE;
        }

        $this->components->info($result['message']);

        return self::SUCCESS;
    }
}
