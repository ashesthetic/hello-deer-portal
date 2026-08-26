<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Time Picker Convenience Range
    |--------------------------------------------------------------------------
    |
    | Generates the preset list x-time-field offers (Phase 4) — from
    | slot_starts_at to slot_ends_at, every slot_interval minutes. This is
    | NOT a validity range: any valid time of day is accepted, including
    | one outside this window (a 4:15am closing time saves silently, no
    | warning — see the brief's own "there is no warning, because they
    | are normal" note).
    |
    */
    'slot_starts_at' => env('SCHEDULE_SLOT_STARTS_AT', '05:30'),
    'slot_ends_at' => env('SCHEDULE_SLOT_ENDS_AT', '23:45'),
    'slot_interval' => (int) env('SCHEDULE_SLOT_INTERVAL', 15),

    /*
    |--------------------------------------------------------------------------
    | Maximum Shift Length
    |--------------------------------------------------------------------------
    |
    | Minutes. What stops a mistyped ends_at from silently becoming a
    | 23-hour shift — see ScheduleValidator (Phase 3).
    |
    */
    'max_shift_minutes' => (int) env('SCHEDULE_MAX_SHIFT_MINUTES', 960),

    /*
    |--------------------------------------------------------------------------
    | Selectable Weeks
    |--------------------------------------------------------------------------
    |
    | How many weeks beyond the current one a week picker offers — see
    | Modules\Core\ValueObjects\ScheduleWeek::selectableWindow().
    |
    */
    'weeks_ahead' => (int) env('SCHEDULE_WEEKS_AHEAD', 5),

    /*
    |--------------------------------------------------------------------------
    | Overtime Warning Thresholds
    |--------------------------------------------------------------------------
    |
    | Minutes. Soft warnings only (ScheduleValidator, Phase 3) — never
    | block a save. These reflect Alberta employment standards as of this
    | writing, not a legal guarantee; this app is not the authority on
    | labour law and these values may need updating independently of any
    | code change.
    |
    */
    'overtime' => [
        'daily_minutes' => (int) env('SCHEDULE_OVERTIME_DAILY_MINUTES', 480),
        'weekly_minutes' => (int) env('SCHEDULE_OVERTIME_WEEKLY_MINUTES', 2640),
    ],

];
