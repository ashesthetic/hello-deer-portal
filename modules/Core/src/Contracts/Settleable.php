<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

/**
 * A record that gets locked or settled — a daily entry at settlement, a
 * payroll run, an invoice marked paid — can implement this so
 * Modules\Core\Models\Audit::snapshot($record) knows what to label the
 * full immutable snapshot it writes at lock time, alongside (not instead
 * of) the ordinary diff rows the lock-write itself already produces.
 * Diff replay is only as trustworthy as the weakest bypass in the chain
 * — a snapshot is the belt to the diff trail's suspenders.
 *
 * No model implements this yet — Entry/Accounting don't exist. This is
 * the mechanism, ready for the first module that needs it:
 *
 *     final class DailyEntry extends Model implements Settleable
 *     {
 *         public function settlementSnapshotLabel(): string
 *         {
 *             return 'settled';
 *         }
 *     }
 *
 *     // in the service that locks it:
 *     Audit::snapshot($entry);
 */
interface Settleable
{
    public function settlementSnapshotLabel(): string;
}
