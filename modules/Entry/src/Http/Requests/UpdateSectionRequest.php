<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

final class UpdateSectionRequest extends FormRequest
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
            // See StoreSectionRequest's own comment on this field.
            'profit_percentage' => ['required', 'numeric', 'between:-1000,1000'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['string', 'max:6'],
        ];
    }
}
