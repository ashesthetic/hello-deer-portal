# 0003. Money Handling and the Audit Trail

## Status

Accepted

## Context

This is a store's financial system. Two things have to be right from day
one, because retrofitting either is painful: how currency is stored and
computed, and how changes to financial records are tracked.

## Decision — Money

All currency is Canadian dollars, stored as **integer cents, never a
float**. `Modules\Core\ValueObjects\Money` wraps `brick/money`'s
`Brick\Money\Money` (correct integer-minor-unit arithmetic, exact decimal
parsing via `brick/math`, no float rounding surprises) fixed to CAD, rather
than depending on a Laravel-specific money wrapper package — brick/money is
mature and does the hard part; the ~150 lines wrapping it are ours to
maintain and reason about, versus tracking a second package's release
cadence for what would otherwise be a thin pass-through.

Fuel volume and fuel price follow the same "never a float" rule but aren't
currency, so they don't go through brick/money: `FuelVolume` (litres, 3
decimal places) and `FuelPrice` (dollars/litre, 3 decimal places — Canadian
pump pricing's tenths-of-a-cent convention, e.g. 149.9¢/L = $1.499/L, lands
exactly on 3 decimals) are plain integer-scaled (×1000) value objects using
`bcmath` for exact decimal string parsing.

`Modules\Core\Casts\{Money,FuelVolume,FuelPrice}Cast` make each of these
transparent on an Eloquent attribute — a model declares
`'unit_price_cents' => MoneyCast::class` and reads/writes the value object,
while the database column stays a plain integer.

## Decision — Audit Trail

> **Update (see ADR 0004):** the mechanism described below —
> `Modules\Core\Concerns\Auditable`, an opt-in per-model trait — was
> replaced by a global `eloquent.*` listener plus tiers/correlation IDs/
> settlement snapshots. The core reasoning immediately below (custom
> table, not `spatie/laravel-activitylog`; raw pre-cast attribute values)
> still holds and motivated extending this table rather than replacing
> it. See `docs/adr/0004-audit-tiers-and-correlation.md` and
> `.claude/rules/auditing.md` for the current mechanism.

A custom `audits` table (`Modules\Core\Models\Audit`, originally paired
with a per-model `Modules\Core\Concerns\Auditable` trait — see the update
note above), not `spatie/laravel-activitylog`.

`spatie/laravel-activitylog` is the right tool for a general "who did what"
activity feed (login attempts, exports, arbitrary actions). Financial
records need something narrower and stricter: field-level before/after
diffs, on an append-only table, under our own schema — the standard advice
for compliance-grade audit trails in finance-adjacent systems. Building the
~40 lines this needs (a `created`/`updated`/`deleted` model-event listener
writing old/new attribute diffs, actor, IP, store) keeps the audit format
exactly what this app needs and adds no new dependency, versus adapting a
general-purpose package's shape to fit.

The audit listener writes through raw (pre-cast) attribute values — a
`Money`-cast column is recorded as its true integer cents, not a
formatted display string, so the audit trail is exact even if display
formatting changes later.

## Consequences

- Every module that has a financial model uses `BelongsToStore`
  (multi-store scoping) and Laravel's own `SoftDeletes` (never
  hard-delete money) together — `module:make-model` scaffolds a model
  with both by default. Auditing itself is automatic (ADR 0004), not a
  third trait to add.
- `TaxRate` exists in Core now (rate stored as integer basis points, dated
  rows so a rate change never rewrites historical figures) without a tax
  *engine* — Entry will read `TaxRate::current('GST')` instead of
  hardcoding `0.05` once it needs to, but the calculation logic itself is
  Entry's to build.
