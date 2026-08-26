<?php

declare(strict_types=1);

namespace Modules\Employee\Exceptions;

use Modules\Employee\DTOs\ScheduleValidationResult;
use RuntimeException;

/**
 * Thrown by ScheduleService::publish() when the week being published
 * still has hard validation errors — "publishing a week with validation
 * errors is refused" is a backend guarantee, not just a Phase 4 UI
 * nicety that a crafted request could bypass. Carries the full result
 * so a caller can show exactly what's wrong, not just that something is.
 */
final class ScheduleValidationException extends RuntimeException
{
    public function __construct(string $message, public readonly ScheduleValidationResult $result)
    {
        parent::__construct($message);
    }
}
