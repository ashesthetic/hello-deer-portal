<?php

declare(strict_types=1);

namespace Modules\Employee\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

/**
 * Schedule is Operational tier, not Financial — deleteWithReason()
 * doesn't strictly require a reason the way it would for a Financial
 * model — but a reason is still collected here, same as every other
 * module's delete-confirmation modal (see
 * modules/Entry/src/Http/Controllers/SectionController.php), for a
 * consistent delete UX and a more useful audit trail regardless of
 * tier.
 */
final class DeleteScheduleRequest extends FormRequest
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
