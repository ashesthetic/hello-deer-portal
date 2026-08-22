<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Carbon\CarbonImmutable;
use Modules\Core\ValueObjects\BusinessDay;

/**
 * Resolves which BusinessDay a given instant falls in, based on the
 * configurable cutover time in config('core.business_day_start_offset')
 * (default "00:00", i.e. business day == calendar day until a module
 * needs otherwise). All storage is UTC; this always works in
 * config('core.display_timezone') (America/Edmonton) since "what day is
 * it for shift purposes" is inherently a local-time question.
 */
final class BusinessDayResolver
{
    public function forInstant(CarbonImmutable $instant): BusinessDay
    {
        $local = $instant->setTimezone(config('core.display_timezone'));
        [$hour, $minute] = $this->cutover();

        $cutoverToday = $local->setTime($hour, $minute, 0);

        $businessDate = $local->lessThan($cutoverToday)
            ? $local->subDay()->startOfDay()
            : $local->startOfDay();

        $startsAt = $businessDate->setTime($hour, $minute, 0);
        $endsAt = $startsAt->addDay();

        return new BusinessDay($businessDate, $startsAt, $endsAt);
    }

    public function today(): BusinessDay
    {
        return $this->forInstant(CarbonImmutable::now());
    }

    /**
     * @return array{0: int, 1: int} [hour, minute]
     */
    private function cutover(): array
    {
        $offset = (string) config('core.business_day_start_offset', '00:00');

        [$hour, $minute] = array_pad(explode(':', $offset), 2, '0');

        return [(int) $hour, (int) $minute];
    }
}
