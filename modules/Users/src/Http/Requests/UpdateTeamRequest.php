<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\Core\Rules\UniqueActive;
use Modules\Users\Models\Team;

final class UpdateTeamRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'max:255', UniqueActive::rule('teams', 'name', $team->id)],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
