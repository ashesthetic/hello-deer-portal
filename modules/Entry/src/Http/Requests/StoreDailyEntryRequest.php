<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\Entry\Http\Requests\Concerns\ValidatesDailyEntryFields;

final class StoreDailyEntryRequest extends FormRequest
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
        $this->withDuplicateBusinessDateCheck($validator, ignoreDailyEntryId: null);
    }
}
