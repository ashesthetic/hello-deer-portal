<?php

declare(strict_types=1);

namespace Modules\Users\Repositories;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\Users\Enums\EmploymentStatus;

final class ActiveEmployeeRepository implements ActiveEmployeeReader
{
    public function active(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where('status', EmploymentStatus::Active->value)
            ->orderBy('name')
            ->get();
    }

    public function findMany(array $userIds): Collection
    {
        if ($userIds === []) {
            return new Collection;
        }

        return User::query()->withTrashed()->whereIn('id', $userIds)->get();
    }

    public function isActive(int $userId): bool
    {
        return User::query()
            ->where('id', $userId)
            ->where('is_active', true)
            ->where('status', EmploymentStatus::Active->value)
            ->exists();
    }
}
