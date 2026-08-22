/**
 * JS counterpart to Modules\Core\Support\AppDate — same format keys,
 * same exact output, for client-side display (e.g. a live-updating
 * clock, or a value rendered before a round-trip to the server).
 * Exposed as the `$dt` Alpine magic (see the bottom of this file).
 *
 * All display text (month/weekday names, am/pm) comes from the
 * hardcoded English arrays below — never from Intl's locale-formatted
 * output, to guarantee it matches AppDate's PHP output exactly and
 * doesn't drift with a browser's ICU data. The one Intl call in this
 * file (see albertaParts()) is used strictly as a numeric wall-clock
 * *parts* extractor — there's no other way to get DST-aware Alberta
 * time in plain JS without a new dependency — never for formatted text.
 *
 * Known, accepted drift risk: TIMEZONE and NULL_PLACEHOLDER below are
 * hardcoded independently of config('core.display_timezone') /
 * config('core.null_placeholder') — there's no config-to-JS injection
 * pipeline in this app to bridge them. Keep both in sync by hand if
 * either changes in core.php.
 */

const TIMEZONE = 'America/Edmonton';
const NULL_PLACEHOLDER = '—';

const MONTHS_FULL = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const DAYS_FULL = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const DAYS_SHORT = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

// Numeric-parts-only formatter — reused across calls since constructing
// an Intl.DateTimeFormat is relatively expensive.
const PARTS_FORMATTER = new Intl.DateTimeFormat('en-US', {
    timeZone: TIMEZONE,
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: 'numeric',
    minute: 'numeric',
    second: 'numeric',
    hour12: false,
});

function pad(n, len = 2) {
    return String(n).padStart(len, '0');
}

/**
 * A value (Date, ISO-ish string, or null/undefined) -> a JS Date, or
 * null. Mirrors AppDate's contract: a bare string is treated as an
 * already-UTC instant (e.g. a raw DB column value), not local text —
 * so 'Z' is appended when the string carries no explicit zone/offset.
 */
function toDate(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? null : value;
    }

    if (typeof value === 'string') {
        const isoish = value.includes('T') ? value : value.replace(' ', 'T');
        const hasZone = /[zZ]|[+-]\d{2}:?\d{2}$/.test(isoish);
        const parsed = new Date(hasZone ? isoish : `${isoish}Z`);

        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }

    return null;
}

/**
 * The Alberta wall-clock parts (DST-aware) for an instant. hour is
 * normalized to 0-23 (some engines report midnight as "24" with
 * hour12: false).
 */
function albertaParts(date) {
    const parts = PARTS_FORMATTER.formatToParts(date);
    const map = {};

    for (const { type, value } of parts) {
        map[type] = value;
    }

    return {
        year: parseInt(map.year, 10),
        month: parseInt(map.month, 10),
        day: parseInt(map.day, 10),
        hour: parseInt(map.hour, 10) % 24,
        minute: parseInt(map.minute, 10),
        second: parseInt(map.second, 10),
    };
}

/**
 * Sakamoto's algorithm — 0 (Sunday) to 6 (Saturday), same convention
 * as JS Date#getDay(). Computed by hand rather than trusting Intl's
 * own weekday-name text, per this file's own no-Intl-for-text rule.
 */
function dayOfWeek(year, month, day) {
    const t = [0, 3, 2, 5, 0, 3, 5, 1, 4, 6, 2, 4];
    let y = year;

    if (month < 3) {
        y -= 1;
    }

    return (y + Math.floor(y / 4) - Math.floor(y / 100) + Math.floor(y / 400) + t[month - 1] + day) % 7;
}

/** Y/M/D calendar arithmetic (not a 24h shift) — DST-irrelevant by construction. */
function addCalendarDays(year, month, day, delta) {
    const d = new Date(Date.UTC(year, month - 1, day));
    d.setUTCDate(d.getUTCDate() + delta);

    return { year: d.getUTCFullYear(), month: d.getUTCMonth() + 1, day: d.getUTCDate() };
}

function hour12(hour) {
    const h = hour % 12;

    return h === 0 ? 12 : h;
}

function ampm(hour) {
    return hour < 12 ? 'am' : 'pm';
}

function time(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${hour12(p.hour)}:${pad(p.minute)}${ampm(p.hour)}`;
}

function timeWithSeconds(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${hour12(p.hour)}:${pad(p.minute)}:${pad(p.second)}${ampm(p.hour)}`;
}

function time24(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${pad(p.hour)}:${pad(p.minute)}`;
}

function dateFull(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${DAYS_FULL[dayOfWeek(p.year, p.month, p.day)]}, ${p.day} ${MONTHS_FULL[p.month - 1]} ${p.year}`;
}

function dateLong(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.day} ${MONTHS_FULL[p.month - 1]} ${p.year}`;
}

function dateMedium(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.day} ${MONTHS_SHORT[p.month - 1]} ${p.year}`;
}

function dateShort(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${pad(p.day)}/${pad(p.month)}/${p.year}`;
}

function iso(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.year}-${pad(p.month)}-${pad(p.day)}`;
}

function dayMonth(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.day} ${MONTHS_SHORT[p.month - 1]}`;
}

function dayMonthLong(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.day} ${MONTHS_FULL[p.month - 1]}`;
}

function monthYear(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${MONTHS_FULL[p.month - 1]} ${p.year}`;
}

function monthYearShort(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${MONTHS_SHORT[p.month - 1]} ${p.year}`;
}

function weekday(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return DAYS_FULL[dayOfWeek(p.year, p.month, p.day)];
}

function weekdayShort(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return DAYS_SHORT[dayOfWeek(p.year, p.month, p.day)];
}

function dateTimeFull(value) {
    return toDate(value) ? `${dateFull(value)} at ${time(value)}` : NULL_PLACEHOLDER;
}

function dateTimeLong(value) {
    return toDate(value) ? `${dateLong(value)} at ${time(value)}` : NULL_PLACEHOLDER;
}

function dateTimeMedium(value) {
    return toDate(value) ? `${dateMedium(value)}, ${time(value)}` : NULL_PLACEHOLDER;
}

function dateTimeShort(value) {
    return toDate(value) ? `${dateShort(value)} ${time(value)}` : NULL_PLACEHOLDER;
}

function isoDateTime(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);

    return `${p.year}-${pad(p.month)}-${pad(p.day)} ${pad(p.hour)}:${pad(p.minute)}`;
}

/**
 * "13 – 15 Aug 2026" / "28 Aug – 2 Sep 2026" / "13 Aug 2026 – 2 Jan 2027",
 * or dateMedium() alone for a same-day range. En dash (–, U+2013).
 */
function dateRange(from, to) {
    const fromDate = toDate(from);
    const toDateValue = toDate(to);

    if (!fromDate || !toDateValue) {
        return NULL_PLACEHOLDER;
    }

    const pf = albertaParts(fromDate);
    const pt = albertaParts(toDateValue);

    if (pf.year === pt.year && pf.month === pt.month && pf.day === pt.day) {
        return dateMedium(from);
    }

    if (pf.year === pt.year && pf.month === pt.month) {
        return `${pf.day} – ${dateMedium(to)}`;
    }

    if (pf.year === pt.year) {
        return `${pf.day} ${MONTHS_SHORT[pf.month - 1]} – ${dateMedium(to)}`;
    }

    return `${dateMedium(from)} – ${dateMedium(to)}`;
}

function timeRange(from, to) {
    if (!toDate(from) || !toDate(to)) {
        return NULL_PLACEHOLDER;
    }

    return `${time(from)} – ${time(to)}`;
}

function smart(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const p = albertaParts(date);
    const now = albertaParts(new Date());

    if (p.year === now.year && p.month === now.month && p.day === now.day) {
        return time(value);
    }

    const yesterday = addCalendarDays(now.year, now.month, now.day, -1);

    if (p.year === yesterday.year && p.month === yesterday.month && p.day === yesterday.day) {
        return `Yesterday, ${time(value)}`;
    }

    if (p.year === now.year) {
        return `${dayMonth(value)}, ${time(value)}`;
    }

    return dateMedium(value);
}

/**
 * "2 hours ago" / "in 3 days" — hand-rolled English, deliberately not
 * Intl.RelativeTimeFormat (that one genuinely is locale-phrase
 * guessing). Close to, but not guaranteed pixel-identical with,
 * AppDate::relative()'s Carbon::diffForHumans() output — replicating
 * Carbon's exact humanization thresholds in JS is out of scope here.
 */
function relative(value) {
    const date = toDate(value);

    if (!date) {
        return NULL_PLACEHOLDER;
    }

    const diffSeconds = Math.round((date.getTime() - Date.now()) / 1000);
    const abs = Math.abs(diffSeconds);

    const UNITS = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
        ['second', 1],
    ];

    for (const [unit, secondsInUnit] of UNITS) {
        if (abs >= secondsInUnit || unit === 'second') {
            const count = Math.max(1, Math.floor(abs / secondsInUnit));
            const plural = count === 1 ? unit : `${unit}s`;

            return diffSeconds <= 0 ? `${count} ${plural} ago` : `in ${count} ${plural}`;
        }
    }

    return NULL_PLACEHOLDER;
}

export const AppDate = {
    time, timeWithSeconds, time24,
    dateFull, dateLong, dateMedium, dateShort, iso,
    dayMonth, dayMonthLong, monthYear, monthYearShort,
    weekday, weekdayShort,
    dateTimeFull, dateTimeLong, dateTimeMedium, dateTimeShort, isoDateTime,
    dateRange, timeRange, smart, relative,
};

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.magic('dt', () => AppDate);
});
