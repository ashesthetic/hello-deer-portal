<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\WorkHours\Http\Requests\Concerns\ValidatesPushPairs;

final class PreviewWorkHoursPushRequest extends FormRequest
{
    use ValidatesPushPairs;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->pushPairRules();
    }
}
