<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Display Timezone
    |--------------------------------------------------------------------------
    |
    | Everything is stored in UTC — config('app.timezone') is deliberately
    | left at "UTC" so timestamps and Carbon::now() never drift from that.
    | This is the *display* timezone: convert to it in views/accessors,
    | never write it to the database. See Blade's @localTime directive
    | and Modules\Core\Services\BusinessDayResolver.
    |
    */
    'display_timezone' => env('CORE_DISPLAY_TIMEZONE', 'America/Edmonton'),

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

];
