<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\WorkHours\Http\Requests\Concerns\ValidatesWorkHourFields;
use Modules\WorkHours\Models\WorkHour;

final class UpdateWorkHourRequest extends FormRequest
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
        // {workHour} is already bound to the real model by the time a
        // form request's own methods run — not a raw id.
        $workHour = $this->route('workHour');
        $ignoreId = $workHour instanceof WorkHour ? $workHour->id : null;

        $this->withDuplicateWorkDateCheck($validator, ignoreWorkHourId: $ignoreId);
    }
}
