<?php

declare(strict_types=1);

namespace Modules\Employee\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\Employee\Rules\MondayDate;

/**
 * "Create with week selection" — the week's metadata only. Shifts are
 * added afterward via UpdateScheduleRequest on the edit page; this
 * request never touches the shifts array.
 */
final class StoreScheduleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'week_start_date' => ['required', 'date_format:Y-m-d', new MondayDate],
        ];
    }
}
