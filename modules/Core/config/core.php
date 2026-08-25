<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Timezone
    |--------------------------------------------------------------------------
    |
    | This app serves one store in one province. There is no UTC storage
    | layer and no second timezone anywhere in the stack — storage and
    | display are both this zone, with no conversion between them. Kept
    | as its own config key (rather than always reading config('app.timezone')
    | directly) so Modules\Core\Support\AppDate and
    | Modules\Core\Services\BusinessDayResolver have one explicit source
    | to depend on. See Blade's @localTime directive and CLAUDE.md
    | non-negotiable #6.
    |
    */
    'timezone' => env('CORE_TIMEZONE', 'America/Edmonton'),

    /*
    |--------------------------------------------------------------------------
    | Default Store
    |--------------------------------------------------------------------------
    |
    | Used by CurrentStoreResolver when the authenticated user has no
    | store_id of their own (or there's no authenticated user, e.g. a
    | console context). There's one store today; this is what a second
    | store's rollout would eventually make dynamic instead of static.
    |
    */
    'default_store_id' => env('CORE_DEFAULT_STORE_ID', 1),

    /*
    |--------------------------------------------------------------------------
    | Business Day Cutover
    |--------------------------------------------------------------------------
    |
    | HH:MM, in app timezone (America/Edmonton). A business day does not
    | necessarily equal a calendar day — a 2am transaction can belong to
    | the *previous* day's shift. Default "00:00" means business day ==
    | calendar day until Entry needs otherwise. See
    | Modules\Core\Services\BusinessDayResolver.
    |
    */
    'business_day_start_offset' => env('CORE_BUSINESS_DAY_START_OFFSET', '00:00'),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Seed
    |--------------------------------------------------------------------------
    |
    | The one super_admin every environment needs — created by
    | Modules\Core\Database\Seeders\SuperAdminSeeder, firstOrCreate by
    | email, safe to re-run anywhere. Defaults preserve the documented
    | local dev login (owner@hellodeer.test / password).
    |
    */
    'super_admin' => [
        'name' => env('CORE_SUPER_ADMIN_NAME', 'Dev Owner'),
        'email' => env('CORE_SUPER_ADMIN_EMAIL', 'owner@hellodeer.test'),
        'password' => env('CORE_SUPER_ADMIN_PASSWORD', 'password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Null Placeholder
    |--------------------------------------------------------------------------
    |
    | What Modules\Core\Support\AppDate's display methods render for a null
    | input, instead of throwing. An em dash — deliberately not a hyphen or
    | "N/A" — reads as "nothing here" without implying an error.
    |
    */
    'null_placeholder' => env('CORE_NULL_PLACEHOLDER', '—'),

    /*
    |--------------------------------------------------------------------------
    | Date/Time Display Formats
    |--------------------------------------------------------------------------
    |
    | The exhaustive catalogue of display format strings Modules\Core\
    | Support\AppDate resolves by key — AppDate::format($value, 'dateMedium'),
    | the identically-named static method AppDate::dateMedium($value), the
    | Carbon macro $instant->dateMedium(), or <x-datetime format="dateMedium">
    | all end up here. Explicit format strings only — Canadian English, no
    | Intl/locale guessing. The keys are the stable public contract; the
    | strings can change without breaking callers. See
    | .claude/rules/datetime.md for the full worked-example table.
    |
    | Not individually env()-bound — this array is a versioned config
    | decision, not a per-deployment setting, matching how every other
    | array-shaped config value in this codebase is edited in place rather
    | than wired to .env.
    |
    */
    'formats' => [
        'time' => 'g:ia',
        'timeWithSeconds' => 'g:i:sa',
        'time24' => 'H:i',
        'dateFull' => 'l, j F Y',
        'dateLong' => 'j F Y',
        'dateMedium' => 'j M Y',
        'dateShort' => 'd/m/Y',
        'iso' => 'Y-m-d',
        'dayMonth' => 'j M',
        'dayMonthLong' => 'j F',
        'monthYear' => 'F Y',
        'monthYearShort' => 'M Y',
        'weekday' => 'l',
        'weekdayShort' => 'D',
        'dateTimeFull' => 'l, j F Y \a\t g:ia',
        'dateTimeLong' => 'j F Y \a\t g:ia',
        'dateTimeMedium' => 'j M Y, g:ia',
        'dateTimeShort' => 'd/m/Y g:ia',
        'isoDateTime' => 'Y-m-d H:i',
    ],

];
