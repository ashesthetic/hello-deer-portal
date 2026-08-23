<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reference-tier audit rows (event + actor only, no field diffs — lookup/
// config-table changes) are purged past their retention window; Financial
// and Operational rows are never purged. See .claude/rules/auditing.md.
Schedule::command('audit:purge-reference')->daily();
