<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Globally Excluded Columns
    |--------------------------------------------------------------------------
    |
    | Never appear in a diff, on any model — pure noise, not sensitivity.
    | created_at/deleted_at are here for two reasons: timestamps are
    | noise the same way updated_at is, and excluding deleted_at
    | specifically is what stops SoftDeletes::restore() (which performs a
    | genuine ->save() internally) from also logging a redundant
    | "updated" row alongside the dedicated "restored" event — see
    | Modules\Core\Listeners\AuditEloquentEvents. deleted_by is here for
    | the identical reason: Modules\Core\Concerns\SoftDeletes::restore()
    | now nulls deleted_by alongside deleted_at in that same ->save(), so
    | it needs the same exclusion. A model can add its own via
    | `public static array $auditExclude`, merged with this list, never
    | replacing it. See Modules\Core\Support\AuditRedactor.
    |
    */
    'excluded_columns' => [
        'created_at',
        'updated_at',
        'deleted_at',
        'deleted_by',
        'remember_token',
        'email_verified_at',
    ],

    /*
    |--------------------------------------------------------------------------
    | Redaction Patterns
    |--------------------------------------------------------------------------
    |
    | Glob-style (Str::is()), matched against the column name. A matching
    | column is still logged as "changed" — just with its value masked, so
    | the fact that a password was rotated stays in the trail without the
    | value ever being. Pattern-based on purpose: a future `sin_number`
    | column is protected the day its migration runs, with nobody having
    | to remember to configure it. A model can add its own via
    | `public static array $auditRedact`, merged with this list.
    |
    */
    'redact_patterns' => [
        '*password*',
        '*token*',
        '*secret*',
        '*_sin',
        '*sin_number*',
        '*api_key*',
    ],

    'redacted_placeholder' => '[redacted]',

    /*
    |--------------------------------------------------------------------------
    | Long Text Truncation
    |--------------------------------------------------------------------------
    |
    | A plain-string field value longer than this, rendered in
    | <x-audit-history>, is truncated with an expander rather than shown
    | in full inline. See Modules\Core\Support\AuditValueResolver.
    |
    */
    'long_text_threshold' => 140,

];
