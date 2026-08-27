<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests\Concerns;

use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\CurrentStore;
use Modules\Core\Rules\AlbertaDate;
use Modules\Core\Support\AppDate;

/**
 * Shared between StoreWorkHourRequest and UpdateWorkHourRequest — same
 * shape as Modules\FuelVolume\Http\Requests\Concerns\
 * ValidatesFuelVolumeEntryFields, the one place they diverge being the
 * duplicate-date check's ignore id on update.
 */
trait ValidatesWorkHourFields
{
    /**
     * Resolves a human-typed "8.5" or "8:30" into an exact minute count
     * before the ordinary numeric rules ever see it — see
     * resolveWorkedMinutes()'s own docblock for why this can't live on
     * DurationCast itself. A non-string (already resolved, or simply
     * absent) input is left untouched.
     */
    public function prepareForValidation(): void
    {
        if (is_string($this->input('worked_minutes'))) {
            $this->merge([
                'worked_minutes' => $this->resolveWorkedMinutes($this->input('worked_minutes')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function workHourFieldRules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'work_date' => ['required', new AlbertaDate, $this->notInFutureRule()],
            'worked_minutes' => ['required', 'integer', 'min:1', 'max:'.(int) config('work-hours.max_daily_minutes')],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function workHourFieldMessages(): array
    {
        $maxHours = (int) config('work-hours.max_daily_minutes') / 60;

        return [
            'worked_minutes.required' => 'Enter the hours worked, e.g. 8.5 or 8:30.',
            'worked_minutes.integer' => 'Enter hours as a decimal (8.5) or h:mm (8:30).',
            'worked_minutes.min' => 'Worked hours must be greater than zero.',
            'worked_minutes.max' => "Worked hours can't exceed {$maxHours} in a single day.",
        ];
    }

    /**
     * Rejects a duplicate (store_id, user_id, work_date) rather than a
     * bare "already taken" — the message links to the existing row,
     * same pattern and session-flash-key convention as
     * ValidatesFuelVolumeEntryFields::withDuplicateBusinessDateCheck().
     * $ignoreWorkHourId is null on create, the record's own id on
     * update.
     */
    protected function withDuplicateWorkDateCheck(Validator $validator, ?int $ignoreWorkHourId): void
    {
        $validator->after(function (Validator $validator) use ($ignoreWorkHourId): void {
            $userId = $this->input('user_id');
            $workDate = $this->input('work_date');

            if (! is_numeric($userId) || ! is_string($workDate) || $workDate === '') {
                return;
            }

            $storeId = app(CurrentStore::class)->id();

            $existingId = DB::table('work_hours')
                ->where('store_id', $storeId)
                ->where('user_id', (int) $userId)
                ->where('work_date', $workDate)
                ->whereNull('deleted_at')
                ->when($ignoreWorkHourId !== null, fn ($query) => $query->where('id', '!=', $ignoreWorkHourId))
                ->value('id');

            if ($existingId === null) {
                return;
            }

            $validator->errors()->add('work_date', 'This employee already has hours recorded for this date.');
            session()->flash('duplicate_work_hour_id', $existingId);
        });
    }

    private function notInFutureRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && $value !== '' && $value > AppDate::today()->toDateString()) {
                $fail('The work date cannot be in the future.');
            }
        };
    }

    /**
     * Minutes is the only exact unit here (see
     * Modules\Core\ValueObjects\Duration's own docblock) — "8.5"/"8:30"
     * are both resolved with plain integer arithmetic, never a float
     * multiply, so a value like "8.13" (not evenly divisible into
     * minutes) still rounds the same way every time rather than
     * drifting with float precision.
     */
    private function resolveWorkedMinutes(string $raw): ?int
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ':')) {
            [$hoursPart, $minutesPart] = array_pad(explode(':', $raw, 2), 2, '');

            if (! ctype_digit($hoursPart) || ! ctype_digit($minutesPart) || (int) $minutesPart > 59) {
                return null;
            }

            return ((int) $hoursPart * 60) + (int) $minutesPart;
        }

        if (! preg_match('/^\d+(?:\.(\d{1,2}))?$/', $raw, $matches)) {
            return null;
        }

        $wholeHours = (int) explode('.', $raw)[0];
        $hundredths = ($wholeHours * 100) + (int) str_pad($matches[1] ?? '', 2, '0');

        // Round-half-up: minutes = hundredths * 60 / 100, in integers.
        return intdiv((6 * $hundredths) + 5, 10);
    }
}
