<?php

declare(strict_types=1);

namespace Modules\Users\Repositories;

use Modules\Users\Contracts\MaskedSinReader;
use Modules\Users\Models\EmployeeConfidential;

final class MaskedSinRepository implements MaskedSinReader
{
    public function maskedSinFor(int $userId): ?string
    {
        return EmployeeConfidential::query()
            ->where('user_id', $userId)
            ->first()
            ?->maskedSinNumber();
    }
}
