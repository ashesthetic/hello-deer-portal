<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

/**
 * Backs the delete confirmation modal — Section is Operational tier,
 * so nothing at the model layer forces a reason the way Financial-tier
 * deleteWithReason() does, but the screen asks unconditionally anyway,
 * same as Users' delete modal.
 */
final class DeleteSectionRequest extends FormRequest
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
