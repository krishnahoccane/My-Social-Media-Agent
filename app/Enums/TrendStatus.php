<?php

namespace App\Enums;

enum TrendStatus: string
{
    case Emerging = 'emerging';
    case Growing = 'growing';
    case Established = 'established';
    case Declining = 'declining';
    case Expired = 'expired';
    case NeedsVerification = 'needs_verification';

    public function label(): string
    {
        return match ($this) {
            self::Emerging => 'Emerging',
            self::Growing => 'Growing',
            self::Established => 'Established',
            self::Declining => 'Declining',
            self::Expired => 'Expired',
            self::NeedsVerification => 'Needs Verification',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Emerging => 'badge-glass-info',
            self::Growing => 'badge-glass-success',
            self::Established => 'badge-glass-primary',
            self::Declining => 'badge-glass-warning',
            self::Expired => 'badge-glass-secondary',
            self::NeedsVerification => 'badge-glass-warning',
        };
    }
}
