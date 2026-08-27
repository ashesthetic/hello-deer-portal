<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\WorkHours\Http\Requests\Concerns\ValidatesWorkHourFields;

final class StoreWorkHourRequest extends FormRequest
{
    use ValidatesWorkHourFields;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->workHourFieldRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->workHourFieldMessages();
    }

    public function withValidator(Validator $validator): void
    {
        $this->withDuplicateWorkDateCheck($validator, ignoreWorkHourId: null);
    }
}
