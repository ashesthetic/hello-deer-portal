<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests;

use Illuminate\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\Users\Http\Requests\Concerns\HasUserFormRules;
use Modules\Users\Rules\Sin;

final class StoreUserRequest extends FormRequest
{
    use HasUserFormRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->userRules(ignoreUserId: null),
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'sin_number' => ['required', new Sin],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->withUserValidator($validator);
    }
}
