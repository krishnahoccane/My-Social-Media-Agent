<?php

namespace App\Enums;

enum CompetitorCategory: string
{
    case Direct = 'direct';
    case Indirect = 'indirect';
    case MarketLeader = 'market_leader';
    case Emerging = 'emerging';
    case Inspiration = 'inspiration';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Direct Competitor',
            self::Indirect => 'Indirect Competitor',
            self::MarketLeader => 'Market Leader',
            self::Emerging => 'Emerging Competitor',
            self::Inspiration => 'Inspiration Brand',
        };
    }
}
