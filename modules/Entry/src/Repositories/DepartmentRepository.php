<?php

declare(strict_types=1);

namespace Modules\Entry\Repositories;

use Illuminate\Support\Collection;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Models\Department;

final class DepartmentRepository implements DepartmentRepositoryContract
{
    public function all(): Collection
    {
        return Department::query()->orderBy('description')->get();
    }

    public function find(string $departmentNumber): ?Department
    {
        return Department::query()->find($departmentNumber);
    }

    public function options(): array
    {
        return $this->all()->pluck('description', 'department_number')->all();
    }
}
