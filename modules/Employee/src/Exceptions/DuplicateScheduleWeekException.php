<?php

declare(strict_types=1);

namespace Modules\Employee\Exceptions;

use RuntimeException;

/**
 * Thrown by ScheduleService::createWeek() when a schedule already exists
 * for the requested (store, week_start_date) — a friendlier, earlier
 * version of the DB's own composite uniqueness constraint, the same
 * pattern every other module's duplicate-date check already uses (see
 * ValidatesDailyEntryFields::withDuplicateBusinessDateCheck()).
 */
final class DuplicateScheduleWeekException extends RuntimeException {}
