<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;
use Modules\Core\Contracts\CurrentStore;
use Modules\Core\Rules\AlbertaDate;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;

/**
 * Shared between StoreFuelVolumeEntryRequest and
 * UpdateFuelVolumeEntryRequest — see each request's own
 * $this->route('fuelVolumeEntry') difference for the one place they
 * diverge (the duplicate-date check has to ignore the record being
 * edited). Same shape as Modules\Entry\Http\Requests\Concerns\
 * ValidatesDailyEntryFields.
 */
trait ValidatesFuelVolumeEntryFields
{
    /**
     * @return array<string, mixed>
     */
    protected function fuelVolumeEntryFieldRules(): array
    {
        // Save as draft skips completeness — types and the uniqueness
        // constraint still apply either way, same rule Daily Data's own
        // ValidatesDailyEntryFields already documents.
        $completenessRule = $this->isDraft() ? 'nullable' : 'required';

        return [
            // AlbertaDate only validates the string is parseable — it
            // does not normalize it. business_date is a plain calendar-
            // day label, not a UTC instant, so the validated string is
            // passed straight through to BusinessDateCast unchanged
            // rather than round-tripped through AppDate::parse(), which
            // is for timestamp columns — same reasoning
            // ValidatesDailyEntryFields documents for the same column.
            'business_date' => ['required', new AlbertaDate],
            'status' => ['required', new Enum(FuelVolumeEntryStatus::class)],
            'notes' => ['nullable', 'string'],

            // Keyed by Modules\FuelVolume\Enums\FuelGrade::value. Every
            // quantity here carries a plain decimal string in its
            // display unit ("179.32" cm, "1.459" $/L, "12345.678" L) —
            // the same value contract x-form.money/x-form.fuel-volume
            // already use, never a raw scaled integer (see
            // .claude/rules/forms.md and .claude/rules/quantities.md).
            // nullable, not required — an entry can be saved as a draft
            // with no grade data typed in at all yet (form binds to the
            // three grade rows, but a request that omits the key
            // entirely, or the array is empty, is still a valid draft
            // save; each grade sub-field's own $completenessRule is
            // what actually gates a Complete save).
            'grades' => ['nullable', 'array'],
            'grades.*.tc_volume_ml' => [$completenessRule, 'numeric', 'min:0'],
            'grades.*.product_height_mm_tenths' => [$completenessRule, 'numeric', 'min:0'],
            'grades.*.price_per_litre_mills' => [$completenessRule, 'numeric', 'min:0'],

            // A repeater, not a fixed set of rows — nullable/empty is
            // valid (no delivery that day), matching "accept a zero
            // added volume" now that Added Fuel is delivery tickets
            // rather than a single daily figure. id is present only
            // when editing an existing delivery row; absent means "new
            // row", per FuelVolumeEntryService::replaceDeliveries().
            'deliveries' => ['nullable', 'array'],
            'deliveries.*.*.id' => ['nullable', 'integer'],
            'deliveries.*.*.ticket_number' => ['required', 'string', 'max:255'],
            'deliveries.*.*.volume_ml' => ['required', 'numeric', 'min:0'],
        ];
    }

    protected function isDraft(): bool
    {
        return $this->input('status') === FuelVolumeEntryStatus::Draft->value;
    }

    /**
     * Rejects a duplicate (store_id, business_date) rather than a bare
     * "already taken" — the message links to the existing entry, same
     * pattern and session-flash key convention as
     * ValidatesDailyEntryFields::withDuplicateBusinessDateCheck().
     * $ignoreFuelVolumeEntryId is null on create, the record's own id on
     * update.
     */
    protected function withDuplicateBusinessDateCheck(Validator $validator, ?int $ignoreFuelVolumeEntryId): void
    {
        $validator->after(function (Validator $validator) use ($ignoreFuelVolumeEntryId): void {
            $businessDate = $this->input('business_date');

            if (! is_string($businessDate) || $businessDate === '') {
                return;
            }

            $storeId = app(CurrentStore::class)->id();

            $existingId = DB::table('fuel_volume_entries')
                ->where('store_id', $storeId)
                ->where('business_date', $businessDate)
                ->whereNull('deleted_at')
                ->when($ignoreFuelVolumeEntryId !== null, fn ($query) => $query->where('id', '!=', $ignoreFuelVolumeEntryId))
                ->value('id');

            if ($existingId === null) {
                return;
            }

            $validator->errors()->add('business_date', 'An entry for this business date already exists.');
            session()->flash('duplicate_fuel_volume_entry_id', $existingId);
        });
    }
}
