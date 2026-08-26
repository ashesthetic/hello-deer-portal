<?php

declare(strict_types=1);

namespace Modules\Employee\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;
use Modules\Employee\Support\ScheduleTime;

/**
 * Saves a week's shifts (and notes) — the id present/absent distinction
 * on each row is what ScheduleService::saveShifts() uses to tell an
 * update from a new row; a persisted row whose id is missing from this
 * submission is deleted. starts_at/ends_at are normalized to a
 * canonical 'H:i:s' before the date_format rule ever runs, so a plain
 * HTML5 <input type="time"> value and any of AppDate's own time formats
 * both validate — see ScheduleTime's own docblock.
 *
 * The editor (Phase 5) submits one row per (active employee × day of
 * the week) unconditionally, string-keyed "{user_id}_{shift_date}" (not
 * a bare numeric index — ScheduleService::saveShifts()/ScheduleValidator
 * both iterate by value only, never by key, so this is a free choice,
 * and a content-derived key lets the edit page look an old-input value
 * back up directly by (user, day) after a validation failure rather
 * than needing a position to stay stable across a request). A row
 * where BOTH starts_at and ends_at are blank means "day off" and is
 * dropped here, before validation — the `required` rules below only
 * ever apply to a row that has at least one of the two filled in,
 * which is what turns a half-filled cell into a real field error
 * instead of it being silently discarded as a day off too.
 */
final class UpdateScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $shifts = $this->input('shifts', []);

        if (! is_array($shifts)) {
            return;
        }

        $normalized = collect($shifts)
            ->filter(function (mixed $row): bool {
                if (! is_array($row)) {
                    return false;
                }

                $startsAt = trim((string) ($row['starts_at'] ?? ''));
                $endsAt = trim((string) ($row['ends_at'] ?? ''));

                return $startsAt !== '' || $endsAt !== '';
            })
            ->map(function (array $row): array {
                $startsAt = ScheduleTime::normalize($row['starts_at'] ?? null);
                $endsAt = ScheduleTime::normalize($row['ends_at'] ?? null);

                $row['starts_at'] = $startsAt ?? $row['starts_at'] ?? null;
                $row['ends_at'] = $endsAt ?? $row['ends_at'] ?? null;

                return $row;
            });

        // Original string keys preserved deliberately — NOT ->values()
        // — the edit page's old-input lookup after a validation failure
        // reads old("shifts.{$cellKey}.starts_at") by the exact same
        // key the form submitted, and re-indexing would break that.
        $this->merge(['shifts' => $normalized->all()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string'],

            'shifts' => ['nullable', 'array'],
            'shifts.*.id' => ['nullable', 'integer'],
            'shifts.*.user_id' => ['required', 'integer'],
            'shifts.*.shift_date' => ['required', 'date_format:Y-m-d'],
            'shifts.*.starts_at' => ['required', 'date_format:H:i:s'],
            'shifts.*.ends_at' => ['required', 'date_format:H:i:s'],
            'shifts.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
