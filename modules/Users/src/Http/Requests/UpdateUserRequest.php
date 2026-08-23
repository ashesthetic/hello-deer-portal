<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\Users\Http\Requests\Concerns\HasUserFormRules;
use Modules\Users\Rules\Sin;

final class UpdateUserRequest extends FormRequest
{
    use HasUserFormRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $subject */
        $subject = $this->route('user');

        return [
            ...$this->userRules(ignoreUserId: $subject->id),
            // Both optional on edit — blank means "don't change it",
            // enforced in UserService, not here. See StoreUserRequest
            // for why sin_number is required there but not here.
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'sin_number' => ['nullable', new Sin],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->withUserValidator($validator);
    }
}
