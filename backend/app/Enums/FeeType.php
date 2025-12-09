<?php

namespace App\Enums;

enum FeeType: string
{
    case PERCENTAGE = 'percentage';
    case FIXED = 'fixed';
    case HYBRID = 'hybrid';

    public function label(): string
    {
        return match($this) {
            self::PERCENTAGE => 'Percentage',
            self::FIXED => 'Fixed Amount',
            self::HYBRID => 'Hybrid (Percentage + Fixed)',
        };
    }
}
