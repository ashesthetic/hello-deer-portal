<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * Which channel produced the current audit-worthy change — web, api,
 * console, or queue. Set by whichever entry point is running
 * (Modules\Core\Http\Middleware\StampCorrelationId for web/api, the
 * CommandStarting listener for console, the JobProcessing listener for
 * queue — all registered in CoreServiceProvider) and read by
 * Modules\Core\Models\Audit::write(). Defaults to a runningInConsole()
 * guess if nothing ever set it explicitly, so it's never blank.
 */
final class AuditSource
{
    private ?string $value = null;

    public function set(string $source): void
    {
        $this->value = $source;
    }

    public function get(): string
    {
        return $this->value ??= (app()->runningInConsole() ? 'console' : 'web');
    }
}
