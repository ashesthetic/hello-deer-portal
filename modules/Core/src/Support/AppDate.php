<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use InvalidArgumentException;
use Modules\Core\Services\BusinessDayResolver;

/**
 * The one sanctioned place ad-hoc date/time formatting, parsing, and
 * UTC-range math happens. Everything else — Carbon macros
 * ($record->created_at->dateMedium()), <x-datetime>, form-request
 * validation (AlbertaDate/AlbertaTime), and the JS $dt Alpine magic —
 * delegates here. scripts/check-dates.sh enforces that nothing else in
 * the app calls whereDate(), Carbon::today()/today(), a raw date(), or
 * an ad-hoc ->format() on a Carbon instance. See .claude/rules/datetime.md.
 *
 * Storage is always UTC (config('app.timezone') stays "UTC"); display is
 * always config('core.display_timezone') (America/Edmonton, DST-aware).
 *
 * IMPORTANT — the two directions of a string input are NOT
 * interchangeable, and every method below is one or the other, never
 * both:
 *   - Every display/range/business-day method (format(), dateMedium(),
 *     startOfLocalDay(), businessDateFor(), etc.) treats a `string`
 *     input as an already-serialized UTC instant (e.g. a raw DB column
 *     value like '2026-08-13 15:45:30') and converts it TO local time
 *     for display or comparison.
 *   - parse() is the only method that goes the other way: it treats its
 *     string input as Alberta-local display text (in any of the
 *     formats below, or ISO) and converts it FROM local time TO a UTC
 *     instant. That's what a form request calls to normalize user
 *     input.
 *
 * Business-day math (businessDateFor(), utcRangeForBusinessDay()) never
 * re-derives the cutover itself — it delegates to the already-tested
 * Modules\Core\Services\BusinessDayResolver, which stays the single
 * owner of that logic.
 *
 * All display methods accept null and return config('core.null_placeholder')
 * (default '—') instead of throwing.
 */
final class AppDate
{
    /**
     * Formats tried by parse(), most-unambiguous-first. Keys resolve
     * against config('core.formats') so the catalogue stays the single
     * source of truth for the pattern strings themselves — only the
     * *order* is decided here. dateShort ('d/m/Y') goes last: it's
     * fully numeric, the one real collision risk against the ISO forms
     * above it. Formats that can't identify a specific calendar date
     * (dayMonth, monthYear, weekday, …) are deliberately not parseable.
     *
     * @var list<string>
     */
    private const PARSE_KEY_ORDER = [
        'isoDateTime',
        'iso',
        'dateTimeFull',
        'dateTimeLong',
        'dateTimeMedium',
        'dateTimeShort',
        'dateFull',
        'dateLong',
        'dateMedium',
        'dateShort',
    ];

    /**
     * A few raw ISO/HTML5 forms not in the display catalogue (e.g. what
     * a <input type="datetime-local"> posts) but worth accepting.
     *
     * @var list<string>
     */
    private const PARSE_EXTRA_FORMATS = [
        'Y-m-d\TH:i:s',
        'Y-m-d\TH:i',
        'Y-m-d H:i:s',
    ];

    private function __construct()
    {
        // Static-only — never instantiated.
    }

    // ---------------------------------------------------------------
    // Format catalogue — one real method per config('core.formats')
    // key, each a one-line delegate to format(). Explicit methods
    // (not __callStatic-generated) so PHPStan and IDEs see a real,
    // checkable signature for every one.
    // ---------------------------------------------------------------

    public static function time(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'time');
    }

    public static function timeWithSeconds(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'timeWithSeconds');
    }

    public static function time24(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'time24');
    }

    public static function dateFull(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateFull');
    }

    public static function dateLong(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateLong');
    }

    public static function dateMedium(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateMedium');
    }

    public static function dateShort(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateShort');
    }

    public static function iso(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'iso');
    }

    public static function dayMonth(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dayMonth');
    }

    public static function dayMonthLong(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dayMonthLong');
    }

    public static function monthYear(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'monthYear');
    }

    public static function monthYearShort(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'monthYearShort');
    }

    public static function weekday(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'weekday');
    }

    public static function weekdayShort(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'weekdayShort');
    }

    public static function dateTimeFull(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateTimeFull');
    }

    public static function dateTimeLong(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateTimeLong');
    }

    public static function dateTimeMedium(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateTimeMedium');
    }

    public static function dateTimeShort(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'dateTimeShort');
    }

    public static function isoDateTime(DateTimeInterface|string|null $value): string
    {
        return self::format($value, 'isoDateTime');
    }

    // ---------------------------------------------------------------
    // Generic resolver
    // ---------------------------------------------------------------

    /**
     * Resolves $value through config('core.formats.'.$key). Null value
     * returns the placeholder; an unknown $key throws
     * InvalidArgumentException (a programmer error, not a display-time
     * null case, so it is not swallowed).
     */
    public static function format(DateTimeInterface|string|null $value, string $key): string
    {
        if ($value === null) {
            return self::placeholder();
        }

        $pattern = config("core.formats.{$key}");

        if (! is_string($pattern)) {
            throw new InvalidArgumentException("Unknown date/time format key [{$key}].");
        }

        return self::toLocal($value)->format($pattern);
    }

    // ---------------------------------------------------------------
    // Composite / derived display
    // ---------------------------------------------------------------

    /**
     * "2 hours ago", "in 3 days" — hand-rolled rather than Carbon's own
     * diffForHumans(): that method's default English phrasing is "3
     * days from now", not "in 3 days", and reaching for it turned out
     * to be reaching for exactly the kind of locale-formatted helper
     * this class exists to avoid. Deterministic English text, and
     * mirrors resources/js/datetime.js's relative() unit-by-unit so
     * PHP and JS agree.
     */
    public static function relative(DateTimeInterface|string|null $value): string
    {
        if ($value === null) {
            return self::placeholder();
        }

        $diffSeconds = self::toUtcInstant($value)->getTimestamp() - CarbonImmutable::now('UTC')->getTimestamp();
        $abs = abs($diffSeconds);

        $units = [
            ['year', 31536000],
            ['month', 2592000],
            ['week', 604800],
            ['day', 86400],
            ['hour', 3600],
            ['minute', 60],
            ['second', 1],
        ];

        foreach ($units as [$unit, $secondsInUnit]) {
            if ($abs >= $secondsInUnit || $unit === 'second') {
                $count = max(1, intdiv($abs, $secondsInUnit));
                $plural = $count === 1 ? $unit : "{$unit}s";

                return $diffSeconds <= 0 ? "{$count} {$plural} ago" : "in {$count} {$plural}";
            }
        }

        return self::placeholder(); // unreachable — satisfies the return type
    }

    /**
     * time() if today, "Yesterday, {time}" if yesterday, "{dayMonth},
     * {time}" if this year, else dateMedium(). For list views.
     */
    public static function smart(DateTimeInterface|string|null $value): string
    {
        if ($value === null) {
            return self::placeholder();
        }

        $local = self::toLocal($value);
        $today = self::today();

        if ($local->isSameDay($today)) {
            return self::time($value);
        }

        if ($local->isSameDay($today->subDay())) {
            return 'Yesterday, '.self::time($value);
        }

        if ($local->year === $today->year) {
            return self::dayMonth($value).', '.self::time($value);
        }

        return self::dateMedium($value);
    }

    /**
     * Collapses a date range: "13 – 15 Aug 2026" (same month+year),
     * "28 Aug – 2 Sep 2026" (same year), "13 Aug 2026 – 2 Jan 2027"
     * (different years), or dateMedium() alone for a same-day range.
     * En dash (–, U+2013) — not a hyphen, and not the em dash
     * (—, U+2014) used for null_placeholder.
     */
    public static function dateRange(DateTimeInterface|string|null $from, DateTimeInterface|string|null $to): string
    {
        if ($from === null || $to === null) {
            return self::placeholder();
        }

        $fromLocal = self::toLocal($from);
        $toLocal = self::toLocal($to);

        if ($fromLocal->isSameDay($toLocal)) {
            return self::dateMedium($from);
        }

        if ($fromLocal->year === $toLocal->year && $fromLocal->month === $toLocal->month) {
            return $fromLocal->format('j').' – '.self::dateMedium($to);
        }

        if ($fromLocal->year === $toLocal->year) {
            return $fromLocal->format('j M').' – '.self::dateMedium($to);
        }

        return self::dateMedium($from).' – '.self::dateMedium($to);
    }

    /**
     * "6:00am – 2:00pm" — for shift schedules.
     */
    public static function timeRange(DateTimeInterface|string|null $from, DateTimeInterface|string|null $to): string
    {
        if ($from === null || $to === null) {
            return self::placeholder();
        }

        return self::time($from).' – '.self::time($to);
    }

    /**
     * "8h 15m", "45m", "1d 4h". Accepts a plain minute count or a
     * CarbonInterval. A true zero always renders "0m" rather than an
     * empty string.
     */
    public static function duration(int|CarbonInterval $minutesOrInterval): string
    {
        $totalMinutes = $minutesOrInterval instanceof CarbonInterval
            ? (int) round($minutesOrInterval->totalMinutes)
            : $minutesOrInterval;

        $sign = $totalMinutes < 0 ? '-' : '';
        $totalMinutes = abs($totalMinutes);

        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $minutes = $totalMinutes % 60;

        $parts = [];

        if ($days > 0) {
            $parts[] = "{$days}d";
        }

        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }

        if ($minutes > 0 || $parts === []) {
            $parts[] = "{$minutes}m";
        }

        return $sign.implode(' ', $parts);
    }

    // ---------------------------------------------------------------
    // Now / today
    // ---------------------------------------------------------------

    /**
     * The current instant, in config('core.display_timezone').
     */
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('core.display_timezone'));
    }

    /**
     * Start of today's local calendar day, in config('core.display_timezone').
     */
    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    // ---------------------------------------------------------------
    // Parsing — Alberta-local display text -> UTC instant
    // ---------------------------------------------------------------

    /**
     * Accepts user input in any of the formats above, or ISO,
     * interprets it as Alberta local time, and returns the equivalent
     * UTC instant. This is what form requests call to normalize input.
     * Throws InvalidArgumentException if no known format matches.
     *
     * Disambiguation is the round-trip check below, not try-order
     * alone: createFromFormat() can leniently accept partial/garbage
     * input, so a candidate is only accepted if re-formatting the
     * parsed result with that same pattern reconstructs the original
     * string exactly (case-insensitively, for am/pm) — a wrong-format
     * false positive is structurally impossible, not just unlikely.
     */
    public static function parse(string $input): CarbonImmutable
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            throw new InvalidArgumentException('AppDate::parse() received an empty string.');
        }

        $candidates = self::PARSE_EXTRA_FORMATS;

        foreach (self::PARSE_KEY_ORDER as $key) {
            $pattern = config("core.formats.{$key}");

            if (is_string($pattern)) {
                $candidates[] = $pattern;
            }
        }

        foreach ($candidates as $pattern) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$pattern, $trimmed, config('core.display_timezone'));
            } catch (InvalidFormatException) {
                continue;
            }

            if ($parsed === null) {
                continue;
            }

            if (strcasecmp($parsed->format($pattern), $trimmed) === 0) {
                return $parsed->utc();
            }
        }

        throw new InvalidArgumentException("AppDate::parse() could not interpret [{$input}] as a date/time.");
    }

    /**
     * The 'Y-m-d' string an HTML5 <input type="date"> expects as its
     * `value` — for a date-only Carbon instance (an Eloquent 'date'
     * cast, e.g. hire_date/date_of_birth), never a UTC-instant
     * conversion: a pure calendar date has no timezone to convert from,
     * so this is a plain reformat, not a display/parse operation.
     * x-form.date's one sanctioned way to get its `value` prop from a
     * model attribute — see .claude/rules/datetime.md and
     * modules/Core/resources/views/components/form/date.blade.php.
     */
    public static function forDateInput(?DateTimeInterface $value): ?string
    {
        return $value?->format('Y-m-d');
    }

    // ---------------------------------------------------------------
    // Local-day / business-day boundaries — UTC instants, for query use
    // ---------------------------------------------------------------

    /**
     * The UTC instant a local calendar day starts (inclusive). $date
     * null means today.
     */
    public static function startOfLocalDay(DateTimeInterface|string|null $date = null): CarbonImmutable
    {
        return self::localDate($date)->utc();
    }

    /**
     * The UTC instant a local calendar day ends (inclusive end, i.e.
     * 23:59:59.999999 local, converted to UTC). Prefer
     * utcRangeForLocalDay() for query boundaries — this exists for
     * display/inspection, not for building a whereBetween() range.
     */
    public static function endOfLocalDay(DateTimeInterface|string|null $date = null): CarbonImmutable
    {
        return self::localDate($date)->endOfDay()->utc();
    }

    /**
     * [startUtc, endUtcExclusive] for a local calendar day. Half-open:
     * the upper bound is the start of the next local day, so it is
     * naturally DST-safe (23h on a spring-forward day, 25h on a
     * fall-back day) with no special-casing — addDay() on a
     * timezone-aware CarbonImmutable adds a calendar day, not a fixed
     * 24 hours.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function utcRangeForLocalDay(DateTimeInterface|string|null $date = null): array
    {
        $start = self::localDate($date);
        $end = $start->addDay();

        return [$start->utc(), $end->utc()];
    }

    /**
     * [startUtc, endUtcExclusive] for a business day, honouring
     * config('core.business_day_start_offset'). Delegates to
     * Modules\Core\Services\BusinessDayResolver — does not re-derive
     * cutover math.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function utcRangeForBusinessDay(DateTimeInterface|string|null $date = null): array
    {
        $resolver = app(BusinessDayResolver::class);

        // A label date D is resolved via D's local 23:59:59 — the one
        // instant on D guaranteed to be at-or-after any possible HH:MM
        // cutover, so it always resolves back to business day D
        // regardless of the configured offset.
        $businessDay = $date === null
            ? $resolver->today()
            : $resolver->forInstant(self::localDate($date)->setTime(23, 59, 59));

        return [$businessDay->startsAt()->utc(), $businessDay->endsAt()->utc()];
    }

    /**
     * The Y-m-d business date a given UTC instant belongs to.
     * Delegates to BusinessDayResolver::forInstant().
     */
    public static function businessDateFor(DateTimeInterface|string $instant): string
    {
        return app(BusinessDayResolver::class)->forInstant(self::toUtcInstant($instant))->label();
    }

    // ---------------------------------------------------------------
    // DST introspection
    // ---------------------------------------------------------------

    /**
     * True if the local calendar day is a DST transition day (23 or 25
     * hours long instead of 24).
     */
    public static function isDstTransitionDay(DateTimeInterface|string|null $date = null): bool
    {
        return self::localDayLengthInHours($date) !== 24;
    }

    /**
     * 23, 24, or 25 — the wall-clock length of a local calendar day.
     */
    public static function localDayLengthInHours(DateTimeInterface|string|null $date = null): int
    {
        [$start, $end] = self::utcRangeForLocalDay($date);

        return (int) round($start->diffInMinutes($end) / 60);
    }

    // ---------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------

    /**
     * Interprets $value as an already-UTC instant (a DateTimeInterface,
     * or a string in UTC — e.g. a raw DB column value) and returns it
     * as a UTC CarbonImmutable.
     */
    private static function toUtcInstant(DateTimeInterface|string $value): CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        return CarbonImmutable::parse($value, 'UTC')->utc();
    }

    /**
     * toUtcInstant($value), converted to config('core.display_timezone').
     */
    private static function toLocal(DateTimeInterface|string $value): CarbonImmutable
    {
        return self::toUtcInstant($value)->setTimezone(config('core.display_timezone'));
    }

    /**
     * Resolves $date to "which Edmonton calendar day" as a
     * start-of-day CarbonImmutable in config('core.display_timezone').
     * Unlike toUtcInstant()/toLocal(), a bare date string here (e.g.
     * '2026-08-13') is treated as *naming* that Edmonton calendar
     * date directly, not as a UTC instant to convert — this backs the
     * day-boundary/business-day family, which is inherently about
     * calendar dates, not instants. Null means today.
     */
    private static function localDate(DateTimeInterface|string|null $date): CarbonImmutable
    {
        if ($date === null) {
            return self::today();
        }

        if ($date instanceof DateTimeInterface) {
            return CarbonImmutable::instance($date)->setTimezone(config('core.display_timezone'))->startOfDay();
        }

        return CarbonImmutable::parse($date, config('core.display_timezone'))->startOfDay();
    }

    /**
     * (string) config('core.null_placeholder', '—').
     */
    private static function placeholder(): string
    {
        return (string) config('core.null_placeholder', '—');
    }
}
