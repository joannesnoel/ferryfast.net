<?php

namespace Database\Factories;

use App\Models\Port;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

class PortFactory extends Factory
{
    protected $model = Port::class;

    public function definition(): array
    {
        return [
            'operator_id' => Operator::factory(),
            'name' => $this->faker->city() . ' Port',
            'code' => strtoupper($this->faker->unique()->lexify('???')),
            'city' => $this->faker->city(),
            'province' => $this->faker->state(),
            'country' => 'PH',
            'address' => $this->faker->address(),
            'latitude' => $this->faker->latitude(4, 21),
            'longitude' => $this->faker->longitude(116, 127),
            'timezone' => 'Asia/Manila',
            'facilities' => ['Waiting Area', 'Restrooms', 'Ticketing Office'],
            'status' => 'active',
        ];
    }

    public function forOperator(Operator $operator): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => $operator->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
