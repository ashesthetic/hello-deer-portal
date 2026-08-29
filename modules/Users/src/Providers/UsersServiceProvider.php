<?php

declare(strict_types=1);

namespace Modules\Users\Providers;

use App\Models\User;
use Modules\Core\Support\ModuleServiceProvider;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\Users\Contracts\EmployeeWageReader;
use Modules\Users\Contracts\MaskedSinReader;
use Modules\Users\Models\Team;
use Modules\Users\Policies\TeamPolicy;
use Modules\Users\Policies\UserPolicy;
use Modules\Users\Repositories\ActiveEmployeeRepository;
use Modules\Users\Repositories\EmployeeWageRepository;
use Modules\Users\Repositories\MaskedSinRepository;

final class UsersServiceProvider extends ModuleServiceProvider
{
    /**
     * The published seams other modules depend on — see
     * ActiveEmployeeReader's own docblock for why the first exists
     * despite User being a free-import exception, and
     * EmployeeWageReader's/MaskedSinReader's for why wage and masked
     * SIN are each their own separate, single-purpose contract rather
     * than methods added there.
     */
    public function register(): void
    {
        $this->app->bind(ActiveEmployeeReader::class, ActiveEmployeeRepository::class);
        $this->app->bind(EmployeeWageReader::class, EmployeeWageRepository::class);
        $this->app->bind(MaskedSinReader::class, MaskedSinRepository::class);
    }

    protected function moduleName(): string
    {
        return 'Users';
    }

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        // EmployeeConfidential has no policy of its own — every check
        // against it is the plain 'view-sensitive-employee-data' ability
        // (Admin+, no record-level nuance: viewing SIN/wage is "Yes" for
        // both Admin and SuperAdmin regardless of the subject's role,
        // unlike edit/delete on the User itself).
        User::class => UserPolicy::class,
        Team::class => TeamPolicy::class,
    ];

    /**
     * Deliberately no module-wide $minimumRole here, unlike a typical
     * single-floor module — this module hosts two different floors
     * (Users routes need Admin+, Team routes only need Manager+, since
     * `manage-teams` is a Manager-floor ability), and $minimumRole gates
     * the *whole* routes/web.php uniformly. Each route in that file
     * carries its own `can:` middleware instead — see that file.
     */

    /**
     * @var array<int, array{key: string, label: string, route?: string|null, parent?: string|null, icon?: string, ability?: string|null, order?: int}>
     */
    protected array $navItems = [
        ['key' => 'users', 'label' => 'Users', 'route' => 'users.index', 'icon' => 'users', 'ability' => 'view-users'],
        // Pure grouping node — no Tools module exists, this is a menu
        // label only. See docs/adr/0006-users-and-employee-confidential.md.
        ['key' => 'tools', 'label' => 'Tools', 'route' => null, 'icon' => 'wrench-screwdriver'],
        ['key' => 'tools.teams', 'label' => 'Teams', 'route' => 'users.teams.index', 'parent' => 'tools', 'icon' => 'user-group', 'ability' => 'manage-teams'],
    ];
}
