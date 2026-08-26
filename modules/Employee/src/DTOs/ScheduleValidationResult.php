<?php

declare(strict_types=1);

namespace Modules\Employee\DTOs;

/**
 * ScheduleValidator's return value — errors block a save, warnings
 * never do. Both are always computed and returned together (Phase 4
 * shows both at once), even when errors make the save a no-op.
 */
final class ScheduleValidationResult
{
    /**
     * @param  list<ScheduleValidationIssue>  $errors
     * @param  list<ScheduleValidationIssue>  $warnings
     */
    public function __construct(
        public readonly array $errors = [],
        public readonly array $warnings = [],
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    public function hasWarnings(): bool
    {
        return $this->warnings !== [];
    }
}
