<?php

declare(strict_types=1);

namespace Modules\WorkHours\Exceptions;

use RuntimeException;

/**
 * Thrown for a whole-request-level push violation — the schedule
 * doesn't exist, isn't published, or a pair's date falls outside the
 * schedule's own week. These reject the entire push rather than
 * producing a per-pair plan status, unlike a future date or a missing
 * shift (both ordinary, expected outcomes — see WorkHoursPushOutcome)
 * — a caller hitting one of these has sent a request that couldn't have
 * come from the real UI, so there's nothing sensible to plan around it.
 */
final class WorkHoursPushException extends RuntimeException {}
