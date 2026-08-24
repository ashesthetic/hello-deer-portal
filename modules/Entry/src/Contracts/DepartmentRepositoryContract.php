<?php

declare(strict_types=1);

namespace Modules\Entry\Contracts;

use Illuminate\Support\Collection;
use Modules\Entry\Models\Department;

/**
 * The published seam for reading pb_departments (see
 * docs/external-tables.md) — other code depends on this contract
 * instead of touching Modules\Entry\Models\Department directly, per
 * docs/adr/0001-module-boundaries.md. Every method here is a plain
 * read: Department already refuses every write path on its own
 * (Modules\Core\Concerns\ReadOnlyModel), so this contract's job is a
 * stable, discoverable seam, not write protection — that's already
 * handled at the model layer regardless of which path a caller takes
 * to get there.
 */
interface DepartmentRepositoryContract
{
    /**
     * Every department, ordered by description.
     *
     * @return Collection<int, Department>
     */
    public function all(): Collection;

    /**
     * A single department by its natural key, or null if it doesn't
     * exist — the "doesn't exist" case is expected and routine here,
     * not exceptional: a section's pivot row can point at a
     * department_number the next manual import removed. See
     * sections:check-orphans (Phase 3).
     */
    public function find(string $departmentNumber): ?Department;

    /**
     * [department_number => trimmed description] — the exact shape
     * x-form.select/x-form.multiselect expect for their `options` prop.
     *
     * @return array<string, string>
     */
    public function options(): array;
}
