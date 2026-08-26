<?php

declare(strict_types=1);

namespace Modules\Employee\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

final class CopyScheduleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_schedule_id' => ['required', 'integer', 'exists:schedules,id'],
        ];
    }
}
