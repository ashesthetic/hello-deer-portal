<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\WorkHours\Http\Requests\Concerns\ValidatesPushPairs;

final class ApplyWorkHoursPushRequest extends FormRequest
{
    use ValidatesPushPairs;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->pushPairRules(),
            // Whether to overwrite hand-adjusted rows too — off by
            // default even if this key is entirely absent from the
            // request. The controller additionally re-checks
            // 'override-work-hours' before ever honouring a true value
            // here — this validation rule only shapes the input, it
            // isn't the authorization gate.
            'override_adjusted' => ['sometimes', 'boolean'],
        ];
    }
}
