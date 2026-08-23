<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Str;

/**
 * One UUID per request/console invocation/queued job, stamped on every
 * audit row written during it so a single form submission touching
 * fourteen rows renders as one history event, not fourteen. Bound
 * singleton (Modules\Core\Providers\CoreServiceProvider::register()):
 * one instance per Application lifetime, matching PHP's shared-nothing
 * request model.
 *
 * Web/API: Modules\Core\Http\Middleware\StampCorrelationId sets it before
 * any module route middleware runs. Console: a CommandStarting listener
 * sets it per Artisan invocation. Queue: a JobProcessing listener sets it
 * per job. Nothing ever reads a null correlation ID — get() self-
 * generates on first read for any context nobody explicitly stamped
 * (e.g. `php artisan tinker`), so this can never be retrofitted onto
 * rows already written without one, but it can also never silently be
 * missing from a row written today.
 */
final class CorrelationId
{
    private ?string $value = null;

    public function set(string $id): void
    {
        $this->value = $id;
    }

    public function get(): string
    {
        return $this->value ??= (string) Str::uuid();
    }
}
