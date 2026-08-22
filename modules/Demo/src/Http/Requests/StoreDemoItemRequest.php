<?php

declare(strict_types=1);

namespace Modules\Demo\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

final class StoreDemoItemRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0'],
            // Dollars, e.g. "12.34" — Money::fromDollars() parses this
            // exactly (no floats) when it's assigned to the model's
            // unit_price_cents attribute; see DemoItemService.
            'unit_price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
