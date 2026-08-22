#!/usr/bin/env bash
set -euo pipefail

# Enforces .claude/rules/datetime.md: banned ad-hoc date/time patterns
# outside Modules\Core\Support\AppDate, the one sanctioned place raw
# Carbon/date calls happen. A genuine false positive (e.g. a future
# $money->format() call site, unrelated to dates) can be silenced with
# a trailing `// check-dates-ignore` comment on that line.
#
# Deliberately avoids bash associative arrays (`declare -A`) — macOS
# ships bash 3.2 by default, which doesn't support them.

cd "$(dirname "$0")/.."

CHECKS="whereDate()|\\bwhereDate\\(
Carbon::today()/CarbonImmutable::today()|\\bCarbon(Immutable)?::today\\(
bare/global today()|(?<!->)(?<!::)(?<!function )\\btoday\\(\\)
raw date()|(?<!->)\\bdate\\(['\"]
ad-hoc ->format()|->format\\("

EXCLUDES=(
    ':(exclude)modules/Core/src/Support/AppDate.php'
    ':(exclude)modules/*/tests/*'
    ':(exclude)tests/*'
    ':(exclude)modules/Core/stubs/*'
    ':(exclude)modules/Core/src/Console/Commands/MakeModuleMigrationCommand.php'
)

violations=0

while IFS='|' read -r label pattern; do
    [ -z "$label" ] && continue

    matches=$(git grep -nP "$pattern" -- app modules "${EXCLUDES[@]}" 2>/dev/null | grep -v 'check-dates-ignore' || true)

    if [ -n "$matches" ]; then
        echo "check-dates: banned pattern [$label]"
        echo "$matches"
        echo
        violations=1
    fi
done <<< "$CHECKS"

if [ "$violations" -ne 0 ]; then
    echo "check-dates: found ad-hoc date/time logic outside Modules\\Core\\Support\\AppDate."
    echo "See .claude/rules/datetime.md."
    exit 1
fi

echo "check-dates: OK"
