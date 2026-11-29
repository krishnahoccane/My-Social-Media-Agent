<?php

namespace App\Enums;

enum AiTaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Low => 'text-bg-light border',
            self::Medium => 'text-bg-primary',
            self::High => 'text-bg-warning',
            self::Urgent => 'text-bg-danger',
        };
    }
}
