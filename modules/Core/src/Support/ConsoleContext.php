<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * The Artisan command name for the currently-running console invocation,
 * if any — set by a CommandStarting listener (Modules\Core\Providers\
 * CoreServiceProvider::registerAuditConsoleContext()), read by AuditActor
 * to label console-driven changes ("System (audit:purge-reference)")
 * instead of writing a null actor.
 */
final class ConsoleContext
{
    private ?string $commandName = null;

    public function startCommand(string $name): void
    {
        $this->commandName = $name;
    }

    public function commandName(): ?string
    {
        return $this->commandName;
    }
}
