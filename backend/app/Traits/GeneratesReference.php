<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait GeneratesReference
{
    /**
     * Generate a unique booking reference.
     */
    public static function generateBookingReference(): string
    {
        $prefix = config('ferry.booking.reference_prefix', 'FT');
        
        do {
            $reference = $prefix . '-' . strtoupper(Str::random(8));
        } while (static::where('booking_reference', $reference)->exists());

        return $reference;
    }

    /**
     * Generate a unique ticket number.
     */
    public static function generateTicketNumber(): string
    {
        $prefix = config('ferry.ticket.number_prefix', 'TKT');
        
        do {
            $number = $prefix . '-' . strtoupper(Str::random(8));
        } while (static::where('ticket_number', $number)->exists());

        return $number;
    }
}
