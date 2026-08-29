<?php

declare(strict_types=1);

namespace Modules\Paystubs\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\DurationCast;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Casts\PlainDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Duration;
use Modules\Core\ValueObjects\Money;

/**
 * One employee's paystub for one pay period — see this table's own
 * migration and docs/payroll/phase-1-plan.md for the full schema
 * rationale.
 *
 * Financial tier: a bare ->delete() throws MissingDeletionReasonException
 * (.claude/rules/soft-deletes.md) — voiding a paystub always goes
 * through ->deleteWithReason(), never a bare delete. A reissue is a
 * brand-new row with reissue_of_paystub_id pointing back at the voided
 * one, never an in-place edit (docs/payroll/phase-1-plan.md decision 3).
 *
 * @property int $store_id
 * @property int $user_id
 * @property CarbonImmutable $pay_date
 * @property CarbonImmutable $period_start
 * @property CarbonImmutable $period_end
 * @property int $tax_year
 * @property int $period_number
 * @property string $employee_display_name_snapshot
 * @property Money $hourly_wage_cents_snapshot
 * @property Duration $worked_minutes_snapshot
 * @property Money $regular_pay_cents
 * @property Money $vacation_pay_cents
 * @property Money $gross_pay_cents
 * @property Money $cpp1_cents
 * @property Money $cpp2_cents
 * @property Money $ei_cents
 * @property Money $federal_tax_cents
 * @property Money $provincial_tax_cents
 * @property Money $ytd_gross_cents
 * @property Money $ytd_cpp1_cents
 * @property Money $ytd_cpp2_cents
 * @property Money $ytd_ei_cents
 * @property Money $ytd_federal_tax_cents
 * @property Money $ytd_provincial_tax_cents
 * @property-read Money $total_deductions_cents cpp1+cpp2+ei+federal+provincial — not a column, see .claude/rules/money.md
 * @property-read Money $net_pay_cents gross - total_deductions — not a column, see .claude/rules/money.md
 */
#[Audited(AuditTier::Financial)]
final class Paystub extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    /** @var list<string> */
    protected array $cascadeDeletes = ['hourSources'];

    protected $fillable = [
        'store_id',
        'user_id',
        'pay_date',
        'period_start',
        'period_end',
        'tax_year',
        'period_number',
        'employee_display_name_snapshot',
        'hourly_wage_cents_snapshot',
        'worked_minutes_snapshot',
        'regular_pay_cents',
        'vacation_pay_cents',
        'gross_pay_cents',
        'cpp1_cents',
        'cpp2_cents',
        'ei_cents',
        'federal_tax_cents',
        'provincial_tax_cents',
        'ytd_gross_cents',
        'ytd_cpp1_cents',
        'ytd_cpp2_cents',
        'ytd_ei_cents',
        'ytd_federal_tax_cents',
        'ytd_provincial_tax_cents',
        'generated_at',
        'generated_by',
        'reissue_of_paystub_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pay_date' => PlainDateCast::class,
            'period_start' => PlainDateCast::class,
            'period_end' => PlainDateCast::class,
            'hourly_wage_cents_snapshot' => MoneyCast::class,
            'worked_minutes_snapshot' => DurationCast::class,
            'regular_pay_cents' => MoneyCast::class,
            'vacation_pay_cents' => MoneyCast::class,
            'gross_pay_cents' => MoneyCast::class,
            'cpp1_cents' => MoneyCast::class,
            'cpp2_cents' => MoneyCast::class,
            'ei_cents' => MoneyCast::class,
            'federal_tax_cents' => MoneyCast::class,
            'provincial_tax_cents' => MoneyCast::class,
            'ytd_gross_cents' => MoneyCast::class,
            'ytd_cpp1_cents' => MoneyCast::class,
            'ytd_cpp2_cents' => MoneyCast::class,
            'ytd_ei_cents' => MoneyCast::class,
            'ytd_federal_tax_cents' => MoneyCast::class,
            'ytd_provincial_tax_cents' => MoneyCast::class,
            'generated_at' => 'datetime',
        ];
    }

    /**
     * Display relation — a deactivated or soft-deleted employee's
     * paystub still renders their name, per .claude/rules/soft-deletes.md.
     * employee_display_name_snapshot covers the same need independent
     * of this relation even existing, but the relation is kept for
     * anything that needs a live field this snapshot doesn't carry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Display-only, for the printed paystub document's header — the
     * BelongsToStore trait itself doesn't publish this relation.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by')->withTrashed();
    }

    public function reissueOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reissue_of_paystub_id');
    }

    /**
     * The reverse of reissueOf() — the paystub (if any) that replaced
     * this one after a void. At most one, since a voided paystub's
     * unique slot only ever admits a single reissue.
     */
    public function reissuedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reissue_of_paystub_id');
    }

    public function hourSources(): HasMany
    {
        return $this->hasMany(PaystubHourSource::class);
    }

    /**
     * The versioned constants used to calculate this paystub, looked
     * up by tax_year (not a hard FK — see this table's own migration
     * docblock for why).
     */
    public function rateTable(): BelongsTo
    {
        return $this->belongsTo(PayrollRateTable::class, 'tax_year', 'tax_year');
    }

    /**
     * Always cpp1+cpp2+ei+federal+provincial — an accessor, never a
     * column, per .claude/rules/money.md: a value fully derived from
     * other columns on the same row can't be independently stored
     * without creating a way for it to drift. Rejected outright in the
     * Phase 6 confirm-request validation if a submission ever includes
     * it.
     */
    protected function totalDeductionsCents(): Attribute
    {
        return Attribute::make(
            get: fn (): Money => $this->cpp1_cents
                ->add($this->cpp2_cents)
                ->add($this->ei_cents)
                ->add($this->federal_tax_cents)
                ->add($this->provincial_tax_cents),
        );
    }

    /**
     * gross - total_deductions — an accessor for the same reason as
     * total_deductions_cents above. This is also what makes "net ==
     * gross - sum(deductions)" (the Phase 3 reconciliation assertion)
     * unbreakable by construction at the persisted-record layer too,
     * not just inside PayrollCalculator.
     */
    protected function netPayCents(): Attribute
    {
        return Attribute::make(
            get: fn (): Money => $this->gross_pay_cents->subtract($this->total_deductions_cents),
        );
    }
}
