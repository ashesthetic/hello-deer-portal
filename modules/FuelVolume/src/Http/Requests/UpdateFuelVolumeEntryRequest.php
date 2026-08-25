<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Modules\Core\Http\Requests\FormRequest;
use Modules\FuelVolume\Http\Requests\Concerns\ValidatesFuelVolumeEntryFields;
use Modules\FuelVolume\Models\FuelVolumeEntry;

final class UpdateFuelVolumeEntryRequest extends FormRequest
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
        // {fuelVolumeEntry} is already bound to the real model by the
        // time a form request's own methods run — not a raw id.
        $fuelVolumeEntry = $this->route('fuelVolumeEntry');
        $ignoreId = $fuelVolumeEntry instanceof FuelVolumeEntry ? $fuelVolumeEntry->id : null;

        $this->withDuplicateBusinessDateCheck($validator, ignoreFuelVolumeEntryId: $ignoreId);
    }
}
