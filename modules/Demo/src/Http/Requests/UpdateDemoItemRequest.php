<?php

declare(strict_types=1);

namespace Modules\Demo\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

final class UpdateDemoItemRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
