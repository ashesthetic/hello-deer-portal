#!/usr/bin/env bash
set -euo pipefail

# Enforces .claude/rules/authorization.md: authorization goes through
# can()/Gate, never a direct role comparison, and Spatie's
# hasRole()/hasAnyRole()/assignRole() (removed from this app) never
# creep back in. A genuine false positive can be silenced with a
# trailing `// check-conventions-ignore` comment on that line.
#
# Deliberately avoids bash associative arrays (`declare -A`) — macOS
# ships bash 3.2 by default, which doesn't support them.

cd "$(dirname "$0")/.."

BASE_EXCLUDES=(
    ':(exclude)modules/*/tests/*'
    ':(exclude)tests/*'
)

ROLE_COMPARISON_EXCLUDES=(
    ':(exclude)modules/Core/src/Enums/Role.php'
    ':(exclude)app/Models/User.php'
    ':(exclude)modules/Core/src/Services/UserRoleService.php'
    ':(exclude)config/abilities.php'
    ':(exclude)modules/*/tests/*'
    ':(exclude)tests/*'
)

violations=0

check() {
    local label="$1"
    local pattern="$2"
    shift 2

    local matches
    matches=$(git grep -nP "$pattern" -- app modules config "$@" 2>/dev/null | grep -v 'check-conventions-ignore' || true)

    if [ -n "$matches" ]; then
        echo "check-conventions: banned pattern [$label]"
        echo "$matches"
        echo
        violations=1
    fi
}

check 'Spatie ->hasRole()' '\->hasRole\(' "${BASE_EXCLUDES[@]}"
check 'Spatie ->hasAnyRole()' '\->hasAnyRole\(' "${BASE_EXCLUDES[@]}"
check 'Spatie ->assignRole()' '\->assignRole\(' "${BASE_EXCLUDES[@]}"
check 'direct ->role comparison' '\->role\b\s*(===|!==|==)' "${ROLE_COMPARISON_EXCLUDES[@]}"

if [ "$violations" -ne 0 ]; then
    echo "check-conventions: found a direct role comparison or a reintroduced Spatie permission call."
    echo "See .claude/rules/authorization.md — use can()/Gate instead."
    exit 1
fi

echo "check-conventions: OK"
