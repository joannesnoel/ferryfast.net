<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform Fee Configuration
    |--------------------------------------------------------------------------
    |
    | Default platform fee settings. These can be overridden per operator.
    |
    */

    'platform' => [
        'fee_type' => env('PLATFORM_FEE_TYPE', 'hybrid'), // percentage, fixed, hybrid
        'fee_percentage' => (float) env('PLATFORM_FEE_PERCENTAGE', 3.00),
        'fee_fixed' => (float) env('PLATFORM_FEE_FIXED', 10.00),
        'currency' => env('PLATFORM_CURRENCY', 'PHP'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Booking Configuration
    |--------------------------------------------------------------------------
    */

    'booking' => [
        'expiry_minutes' => (int) env('BOOKING_EXPIRY_MINUTES', 15),
        'reference_prefix' => env('BOOKING_REFERENCE_PREFIX', 'FT'),
        'min_hours_before_departure' => (int) env('BOOKING_MIN_HOURS_BEFORE', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seat Reservation Configuration
    |--------------------------------------------------------------------------
    */

    'reservation' => [
        'ttl_minutes' => (int) env('SEAT_RESERVATION_MINUTES', 10),
        'max_passengers_per_booking' => (int) env('MAX_PASSENGERS_PER_BOOKING', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Schedule Configuration
    |--------------------------------------------------------------------------
    |
    | auto_extend_days > 0 makes the weekly `schedules:extend` task repeat each
    | operator's recent sailing pattern so this many days ahead always have
    | sailings. Leave at 0 when operators manage their own timetables.
    |
    */

    'schedules' => [
        'auto_extend_days' => (int) env('SCHEDULE_AUTO_EXTEND_DAYS', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Configuration
    |--------------------------------------------------------------------------
    */

    'ticket' => [
        'number_prefix' => env('TICKET_NUMBER_PREFIX', 'TKT'),
        'qr_size' => (int) env('TICKET_QR_SIZE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Passenger Types
    |--------------------------------------------------------------------------
    */

    'passenger_types' => [
        'adult' => [
            'min_age' => 12,
            'max_age' => null,
            'id_required' => true,
        ],
        'child' => [
            'min_age' => 2,
            'max_age' => 11,
            'id_required' => false,
        ],
        'infant' => [
            'min_age' => 0,
            'max_age' => 1,
            'id_required' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported ID Types
    |--------------------------------------------------------------------------
    */

    'id_types' => [
        'passport' => 'Passport',
        'national_id' => 'National ID (PhilID)',
        'drivers_license' => "Driver's License",
        'postal_id' => 'Postal ID',
        'voters_id' => "Voter's ID",
        'prc_id' => 'PRC ID',
        'senior_citizen_id' => 'Senior Citizen ID',
        'pwd_id' => 'PWD ID',
        'company_id' => 'Company ID',
        'school_id' => 'School ID',
        'other' => 'Other Government ID',
    ],

];
