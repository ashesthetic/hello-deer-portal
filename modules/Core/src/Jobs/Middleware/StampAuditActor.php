<?php

declare(strict_types=1);

namespace Modules\Core\Jobs\Middleware;

use Closure;
use Modules\Core\Support\AuditSource;
use Modules\Core\Support\JobActorContext;

/**
 * Job middleware: binds the dispatching user (captured by
 * Modules\Core\Concerns\CapturesDispatchingActor) into JobActorContext
 * for the duration of the job's handle() call, so any model change the
 * job makes is attributed to that user rather than a blank actor.
 * Forward-looking — no Job class in this app uses it yet. Add
 * `use CapturesDispatchingActor` and `middleware() => [new StampAuditActor]`
 * to a real Job class to wire it in.
 */
final class StampAuditActor
{
    public function handle(mixed $job, Closure $next): mixed
    {
        $context = app(JobActorContext::class);
        $context->setUserId(property_exists($job, 'auditActorId') ? $job->auditActorId : null);
        app(AuditSource::class)->set('queue');

        try {
            return $next($job);
        } finally {
            $context->setUserId(null);
        }
    }
}
