<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case SCHEDULED = 'scheduled';
    case BOARDING = 'boarding';
    case DEPARTED = 'departed';
    case ARRIVED = 'arrived';
    case CANCELLED = 'cancelled';
    case DELAYED = 'delayed';

    public function label(): string
    {
        return match($this) {
            self::SCHEDULED => 'Scheduled',
            self::BOARDING => 'Boarding',
            self::DEPARTED => 'Departed',
            self::ARRIVED => 'Arrived',
            self::CANCELLED => 'Cancelled',
            self::DELAYED => 'Delayed',
        };
    }

    public function canBook(): bool
    {
        return in_array($this, [self::SCHEDULED, self::DELAYED]);
    }
}
