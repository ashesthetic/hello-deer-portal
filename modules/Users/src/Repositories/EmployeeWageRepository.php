<?php

declare(strict_types=1);

namespace Modules\Users\Repositories;

use Modules\Users\Contracts\EmployeeWageReader;
use Modules\Users\Models\EmployeeConfidential;

final class EmployeeWageRepository implements EmployeeWageReader
{
    public function hourlyWageCentsFor(int $userId): ?int
    {
        return EmployeeConfidential::query()
            ->where('user_id', $userId)
            ->first()
            ?->hourly_wage_cents
            ?->cents();
    }
}
