<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * Work-authorization status, stored on Modules\Users\Models\EmployeeConfidential
 * (not `users` — see that model's own docblock for the confidentiality
 * split). A SIN beginning with 9 indicates a temporary resident; that
 * validation lives on the form request, not here, since it reads the SIN
 * digits rather than this enum — but Work Permit / Study Permit sharing
 * the same "expiry is required" rule does live here, one place both the
 * form request and any future reminder job can call.
 */
enum StatusInCanada: string
{
    case Citizen = 'citizen';
    case PermanentResident = 'permanent_resident';
    case WorkPermit = 'work_permit';
    case StudyPermit = 'study_permit';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Citizen => 'Citizen',
            self::PermanentResident => 'Permanent Resident',
            self::WorkPermit => 'Work Permit',
            self::StudyPermit => 'Study Permit',
            self::Other => 'Other',
        };
    }

    /**
     * Work Permit / Study Permit statuses are inherently time-limited —
     * a status expiry date is required for these regardless of the SIN's
     * own leading digit (the two "requires an expiry" rules are ORed
     * together on the form request, not mutually exclusive).
     */
    public function requiresStatusExpiry(): bool
    {
        return $this === self::WorkPermit || $this === self::StudyPermit;
    }
}
