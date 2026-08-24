<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * How loud DailyEntryReconciler renders a check's disagreement. Never
 * blocks a save either way — Informational and Warning both just
 * change how the Phase 3 reconciliation panel styles the row (amber for
 * Warning, never red — see that phase's own brief).
 */
enum ReconciliationSeverity: string
{
    case Informational = 'informational';
    case Warning = 'warning';

    public function label(): string
    {
        return match ($this) {
            self::Informational => 'Informational',
            self::Warning => 'Warning',
        };
    }
}
