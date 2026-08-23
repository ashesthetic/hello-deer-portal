<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\Core\Rules\UniqueActive;

final class StoreTeamRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', UniqueActive::rule('teams', 'name')],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
