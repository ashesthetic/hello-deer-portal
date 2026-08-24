<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

/**
 * DailyEntry is Financial tier, so deleteWithReason() itself would
 * throw MissingDeletionReasonException without one — this validation is
 * a friendlier, earlier version of the same requirement, same shape as
 * DeleteSectionRequest.
 */
final class DeleteDailyEntryRequest extends FormRequest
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
