<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

final class StoreSectionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            // Not existence-validated against pb_departments: a submitted
            // id going stale between page-load and submit is exactly the
            // orphan case the UI already renders gracefully (see
            // Modules\Entry\Models\Section::formatDepartmentLabel()), not
            // an error condition to reject at the door.
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['string', 'max:6'],
        ];
    }
}
