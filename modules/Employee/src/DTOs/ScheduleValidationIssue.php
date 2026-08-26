<?php

declare(strict_types=1);

namespace Modules\Employee\DTOs;

/**
 * One error or warning from ScheduleValidator, carrying enough context
 * ($userId/$date) for Phase 4's editor to place it against the
 * offending employee row or day column rather than showing a flat,
 * unattributed list.
 */
final class ScheduleValidationIssue
{
    public function __construct(
        public readonly string $message,
        public readonly ?int $userId = null,
        public readonly ?string $date = null,
    ) {}
}
