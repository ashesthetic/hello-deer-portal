<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\Enums\Role;
use Modules\Core\ModuleManager;
use Modules\Core\Support\MenuRegistry;

final class ModuleCacheCommand extends Command
{
    protected $signature = 'module:cache';

    protected $description = 'Cache the module manifest so production skips the filesystem scan';

    public function handle(ModuleManager $manager): int
    {
        $manager->cache();

        $this->components->info('Module manifest cached at bootstrap/cache/modules.php.');

        // Warm the per-role menu tree cache — see .claude/rules/navigation.md.
        // Safe here: an Artisan command runs inside a fully booted
        // Application, so every module's nav items and abilities are
        // already registered/merged.
        foreach (Role::cases() as $role) {
            MenuRegistry::resolveForRole($role);
        }

        $this->components->info('Menu tree cached for '.count(Role::cases()).' roles.');

        return self::SUCCESS;
    }
}
