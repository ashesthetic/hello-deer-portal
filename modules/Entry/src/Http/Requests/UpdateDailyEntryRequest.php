<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\Entry\Http\Requests\Concerns\ValidatesDailyEntryFields;
use Modules\Entry\Models\DailyEntry;

final class UpdateDailyEntryRequest extends FormRequest
{
    use ValidatesDailyEntryFields;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->dailyEntryFieldRules();
    }

    public function withValidator(Validator $validator): void
    {
        // {dailyEntry} is already bound to the real model by the time a
        // form request's own methods run — not a raw id — so this reads
        // its id rather than (int) casting the route parameter itself.
        $dailyEntry = $this->route('dailyEntry');
        $ignoreId = $dailyEntry instanceof DailyEntry ? $dailyEntry->id : null;

        $this->withDuplicateBusinessDateCheck($validator, ignoreDailyEntryId: $ignoreId);
    }
}
