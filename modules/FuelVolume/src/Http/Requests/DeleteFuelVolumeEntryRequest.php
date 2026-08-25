<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

/**
 * FuelVolumeEntry is Financial tier, so deleteWithReason() itself would
 * throw MissingDeletionReasonException without one — this validation is
 * a friendlier, earlier version of the same requirement, same shape as
 * DeleteDailyEntryRequest/DeleteSectionRequest.
 */
final class DeleteFuelVolumeEntryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
