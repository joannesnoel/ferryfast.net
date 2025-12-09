<?php

namespace App\Enums;

enum BoardingStatus: string
{
    case PENDING = 'pending';
    case CHECKED_IN = 'checked_in';
    case BOARDED = 'boarded';
    case NO_SHOW = 'no_show';

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pending',
            self::CHECKED_IN => 'Checked In',
            self::BOARDED => 'Boarded',
            self::NO_SHOW => 'No Show',
        };
    }
}
