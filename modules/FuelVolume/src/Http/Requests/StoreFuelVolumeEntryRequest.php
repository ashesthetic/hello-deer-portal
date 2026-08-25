<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\FuelVolume\Http\Requests\Concerns\ValidatesFuelVolumeEntryFields;

final class StoreFuelVolumeEntryRequest extends FormRequest
{
    use ValidatesFuelVolumeEntryFields;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->fuelVolumeEntryFieldRules();
    }

    public function withValidator(Validator $validator): void
    {
        $this->withDuplicateBusinessDateCheck($validator, ignoreFuelVolumeEntryId: null);
    }
}
