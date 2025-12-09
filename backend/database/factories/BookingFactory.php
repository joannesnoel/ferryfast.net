<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\Schedule;
use App\Models\User;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $adults = $this->faker->numberBetween(1, 4);
        $children = $this->faker->numberBetween(0, 2);
        $infants = $this->faker->numberBetween(0, 1);
        $total = $adults + $children + $infants;
        $subtotal = $total * $this->faker->numberBetween(500, 2000);
        $fee = round($subtotal * 0.025, 2);

        return [
            'operator_id' => Operator::factory(),
            'booking_reference' => strtoupper(Str::random(8)),
            'schedule_id' => Schedule::factory(),
            'user_id' => null,
            'contact_name' => $this->faker->name(),
            'contact_email' => $this->faker->safeEmail(),
            'contact_phone' => $this->faker->phoneNumber(),
            'adult_count' => $adults,
            'child_count' => $children,
            'infant_count' => $infants,
            'total_passengers' => $total,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'platform_fee' => $fee,
            'total_amount' => $subtotal + $fee,
            'currency' => 'PHP',
            'status' => BookingStatus::PENDING,
            'payment_status' => PaymentStatus::PENDING,
            'payment_method' => null,
            'expires_at' => now()->addMinutes(15),
            'booked_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::CONFIRMED,
            'payment_status' => PaymentStatus::PAID,
            'payment_method' => $this->faker->randomElement(['gcash', 'maya', 'card']),
            'expires_at' => null,
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::CANCELLED,
            'cancelled_at' => now(),
        ]);
    }

    public function forOperator(Operator $operator): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => $operator->id,
        ]);
    }

    public function forSchedule(Schedule $schedule): static
    {
        return $this->state(fn (array $attributes) => [
            'schedule_id' => $schedule->id,
            'operator_id' => $schedule->operator_id,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => $user->phone,
        ]);
    }
}
