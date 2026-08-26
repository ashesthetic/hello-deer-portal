<?php

declare(strict_types=1);

namespace Modules\Employee\Support;

use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;

/**
 * Lenient time-string normalization for starts_at/ends_at — accepts a
 * plain HTML5 <input type="time"> value ('H:i'/'H:i:s') or any of
 * config('core.formats.time'/'timeWithSeconds') ('g:ia'/'g:i:sa'),
 * returns a canonical 'H:i:s' string for storage, or null if nothing
 * matched (a field error, never a silently-zeroed time — see
 * ScheduleValidator's own use of this). The full lenient-typed-input UX
 * ("935" -> "09:35", a convenience-preset combobox) is Phase 4's
 * x-time-field; this is the server-side floor every path funnels
 * through regardless of what the client sent, the same "never trust
 * the client alone" discipline AppDate::parse() applies to dates.
 *
 * Disambiguation is the same round-trip check AppDate::parse() uses: a
 * candidate format is only accepted if re-formatting the parsed result
 * with that same pattern reconstructs the original string exactly.
 */
final class ScheduleTime
{
    private function __construct()
    {
        // Static-only.
    }

    /**
     * @var list<string>
     */
    private const FORMATS = ['H:i:s', 'H:i', 'g:ia', 'g:i:sa', 'g:i a', 'g:i:s a'];

    public static function normalize(mixed $raw): ?string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $trimmed = trim($raw);

        foreach (self::FORMATS as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $trimmed);
            } catch (InvalidFormatException) {
                continue;
            }

            if ($parsed !== null && strcasecmp($parsed->format($format), $trimmed) === 0) {
                return $parsed->format('H:i:s');
            }
        }

        return null;
    }
}
