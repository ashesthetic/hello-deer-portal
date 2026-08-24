#!/usr/bin/env bash
set -euo pipefail

# Enforces .claude/rules/authorization.md: authorization goes through
# can()/Gate, never a direct role comparison, and Spatie's
# hasRole()/hasAnyRole()/assignRole() (removed from this app) never
# creep back in. Also enforces .claude/rules/auditing.md: bulk
# ->update()/->delete() on a query, ->saveQuietly(), and
# ->withoutEvents() all bypass Eloquent's model events, so the global
# audit listener never sees them — banned below. Also enforces
# .claude/rules/soft-deletes.md: ->forceDelete()/->forceDeleteQuietly()
# are a real, permanent hard delete — banned outright, no escape hatch
# except a not-yet-built super_admin-only maintenance command. The
# existing bulk ->delete() ban above is now explicitly dual-purpose too
# (audit-bypass AND hard/bulk-delete-ban).
#
# Two different escape-hatch conventions on purpose: the role-comparison
# checks accept a bare trailing `// check-conventions-ignore` comment
# (unchanged, pre-existing behavior); the auditing checks require a
# reason after the marker (`// check-conventions-ignore: <reason>`) —
# "no empty exclusions" for something that can silently blow a hole in
# the audit trail. audit:purge-reference's one sanctioned bulk-delete
# (Reference-tier rows past retention) carries exactly that reasoned
# comment; that's the pattern to copy for the rare other genuine case
# (a documented data migration, a seeder already wrapped in
# Audit::disableFor()).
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

# Same shape as check(), but requires a *reason* after the ignore marker
# rather than accepting the bare token — see the header comment above.
check_reasoned() {
    local label="$1"
    local pattern="$2"
    shift 2

    # -E, not -P: this pipe stage runs through the system grep, and
    # macOS's default BSD grep has no -P (PCRE) support — only `git grep`
    # does. Silently mismatching here would mean the reasoned-comment
    # check never actually filters anything, which is worse than not
    # having the check at all.
    local matches
    matches=$(git grep -nP "$pattern" -- app modules config "$@" 2>/dev/null | grep -vE 'check-conventions-ignore:[[:space:]]*[^[:space:]]' || true)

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

# Deliberately over-bans: this can't distinguish a genuine bulk
# query-builder ->where(...)->update(...) from a chained single-model
# call like ->fresh()->update(...) — both match. Over-banning is the
# safer failure direction for a financial audit system; the fix is the
# reasoned ignore comment, not a smarter (and more fragile) regex.
check_reasoned 'bulk ->update()/->delete() bypasses the audit listener' '\)\s*->(update|delete)\(' "${BASE_EXCLUDES[@]}"

# Enforces .claude/rules/forms.md: every form field goes through
# modules/Core/resources/views/components/form/x-form.* (label/required/
# help/error/old()/disabled/readonly wiring lives in exactly one place),
# never a raw <input>/<select>/<textarea>/submit-<button>. Scoped to
# Blade view directories only (not the app/modules/config roots
# check()/check_reasoned() scan) — the field components' own internals,
# under components/form/, are the one legitimate exception. Same
# reasoned-comment escape hatch as check_reasoned() above, just wrapped
# in a Blade comment: {{-- check-conventions-ignore: <reason> --}}.
RAW_HTML_EXCLUDES=(
    ':(exclude)modules/*/tests/**'
    ':(exclude)tests/**'
    ':(exclude)modules/Core/resources/views/components/form/**'
)

check_reasoned_blade() {
    local label="$1"
    local pattern="$2"

    # 'modules/*/resources/views' alone (no trailing /**) only matches
    # that exact path, never anything nested under it — git's pathspec
    # glob doesn't cross '/' on a single '*'. The /** suffix on both the
    # positive paths and the excludes below is load-bearing, not
    # decorative.
    local matches
    matches=$(git grep -nP "$pattern" -- 'modules/*/resources/views/**' 'resources/views/**' "${RAW_HTML_EXCLUDES[@]}" 2>/dev/null | grep -vE 'check-conventions-ignore:[[:space:]]*[^[:space:]]' || true)

    if [ -n "$matches" ]; then
        echo "check-conventions: banned pattern [$label]"
        echo "$matches"
        echo
        violations=1
    fi
}

check_reasoned_blade 'raw <input> outside x-form components' '<input\b'
check_reasoned_blade 'raw <select> outside x-form components' '<select\b'
check_reasoned_blade 'raw <textarea> outside x-form components' '<textarea>'
check_reasoned_blade 'raw submit <button> outside x-button' '<button\s+type="submit"'
check_reasoned '->saveQuietly() bypasses the audit listener' '\->saveQuietly\(' "${BASE_EXCLUDES[@]}"
check_reasoned '->withoutEvents() bypasses the audit listener' '\->withoutEvents\(' "${BASE_EXCLUDES[@]}"

# attach()/detach()/sync() on a relation perform a raw pivot-table query
# — no Eloquent model events fire for them in this Laravel version (no
# PivotAttached/PivotDetached/PivotSynced event classes exist), so the
# audit listener can never see a pivot change on its own. Use
# Modules\Core\Concerns\AuditsPivotChanges's auditedAttach()/
# auditedDetach()/auditedSync() wrappers instead.
check_reasoned '->attach()/->detach()/->sync() on a relation bypasses the audit listener' '\->(attach|detach|sync)\(' "${BASE_EXCLUDES[@]}" ':(exclude)modules/Core/src/Concerns/AuditsPivotChanges.php'

# A real, permanent hard delete — nothing is ever deleted from this
# system. No escape path is pre-built: the eventual super_admin-only
# maintenance command must not exist yet (see .claude/rules/soft-deletes.md).
check_reasoned '->forceDelete()/->forceDeleteQuietly() performs a permanent hard delete' '\->forceDelete(Quietly)?\(' "${BASE_EXCLUDES[@]}"

if [ "$violations" -ne 0 ]; then
    echo "check-conventions: found a direct role comparison, a reintroduced Spatie permission call,"
    echo "a bulk-op/saveQuietly/withoutEvents call that bypasses the audit trail, a hard delete,"
    echo "or raw form markup outside modules/Core/resources/views/components/form/."
    echo "See .claude/rules/authorization.md, .claude/rules/auditing.md, .claude/rules/soft-deletes.md,"
    echo "and .claude/rules/forms.md."
    exit 1
fi

echo "check-conventions: OK"
