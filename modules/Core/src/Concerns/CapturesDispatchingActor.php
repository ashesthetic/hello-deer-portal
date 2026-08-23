<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * A future queued Job class uses this to remember who dispatched it, so
 * the audit trail can attribute the job's changes to that user instead of
 * a blank actor once it actually runs on a worker (where Auth::check()
 * is false). Call captureAuditActor() from the job's own constructor:
 *
 *     final class SettlePayroll implements ShouldQueue
 *     {
 *         use CapturesDispatchingActor;
 *
 *         public function __construct(private readonly PayrollRun $run)
 *         {
 *             $this->captureAuditActor();
 *         }
 *
 *         public function middleware(): array
 *         {
 *             return [new StampAuditActor];
 *         }
 *     }
 *
 * Forward-looking infrastructure — no Job class in this app uses it yet.
 * See Modules\Core\Support\JobActorContext and
 * Modules\Core\Jobs\Middleware\StampAuditActor.
 */
trait CapturesDispatchingActor
{
    public ?int $auditActorId = null;

    public function captureAuditActor(): void
    {
        $this->auditActorId = Auth::id();
    }
}
