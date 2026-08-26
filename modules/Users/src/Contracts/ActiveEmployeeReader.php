<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The published seam for reading employees — Modules\Employee (and any
 * future module needing "who works here") depends on this, never on
 * App\Models\User's query builder directly, per
 * docs/adr/0001-module-boundaries.md. This is the first contract in the
 * codebase actually consumed cross-module — FuelVolumeReader, the
 * pattern this one copies, is published but not yet used by anything
 * outside its own module.
 *
 * Even though User itself is a documented free-import exception
 * (.claude/rules/users.md — every module may already import it
 * directly, the same as Modules\Core\Enums\Role), this contract still
 * earns its place: "currently active and schedulable" is a specific,
 * curated definition (is_active AND status===Active, neither field
 * alone — see .claude/rules/users.md's own explanation of the two
 * flags) that deserves one owned place to live rather than being
 * reimplemented at every call site.
 */
interface ActiveEmployeeReader
{
    /**
     * Every employee currently active and schedulable, ordered by name
     * — the set a "new shift" employee picker offers. Never includes a
     * soft-deleted user.
     *
     * @return Collection<int, User>
     */
    public function active(): Collection;

    /**
     * One or more employees by id, regardless of active/deactivated/
     * soft-deleted status — the set an already-saved shift needs to
     * keep rendering correctly. A shift scheduled for an employee who
     * is later deactivated, or even soft-deleted, must never silently
     * lose its employee's name; this is the read path that guarantees
     * it. Order is not guaranteed; ids that don't exist at all are
     * simply absent from the result, never an error.
     *
     * @param  list<int>  $userIds
     * @return Collection<int, User>
     */
    public function findMany(array $userIds): Collection;

    /**
     * True only if $userId is both is_active and
     * status===EmploymentStatus::Active — the same definition active()
     * filters by, exposed as a single check for a "should this shift be
     * skipped" decision (see Modules\Employee\Services\
     * ScheduleService::copyFromWeek()). False for an id that doesn't
     * exist at all.
     */
    public function isActive(int $userId): bool;
}
