<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * The user id a queued job was dispatched on behalf of, for the duration
 * of that job's handle() call — bound by
 * Modules\Core\Jobs\Middleware\StampAuditActor, read by AuditActor as the
 * second link in the actor-resolution chain (after "is someone actually
 * authenticated right now", which isn't true inside a queue worker).
 *
 * Forward-looking: this app has no queue/job infrastructure in use yet
 * (confirmed by grep — zero ShouldQueue classes anywhere), so nothing
 * sets this today. It exists so the first real Job class only needs
 * `use CapturesDispatchingActor` + `$job->middleware()` returning
 * `[new StampAuditActor]` — no changes to the auditing system itself.
 */
final class JobActorContext
{
    private ?int $userId = null;

    public function setUserId(?int $userId): void
    {
        $this->userId = $userId;
    }

    public function userId(): ?int
    {
        return $this->userId;
    }
}
