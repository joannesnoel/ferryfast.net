<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            'default_fee_type' => 'hybrid',
            'default_percentage_rate' => 3.00,
            'default_fixed_fee' => 10.00,
            'default_currency' => 'PHP',
            'booking_expiry_minutes' => 15,
            'seat_reservation_minutes' => 10,
            'max_passengers_per_booking' => 10,
            'min_hours_before_departure' => 1,
        ];

        foreach ($settings as $key => $value) {
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
