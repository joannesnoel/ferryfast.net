<?php

namespace Database\Factories;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OperatorFactory extends Factory
{
    protected $model = Operator::class;

    public function definition(): array
    {
        $name = $this->faker->company() . ' Ferries';
        
        return [
            'uuid' => Str::uuid(),
            'name' => $name,
            'slug' => Str::slug($name),
            'domain' => Str::slug($name) . '.ferryfast.net',
            'email' => $this->faker->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'status' => 'active',
            'settings' => [
                'timezone' => 'Asia/Manila',
                'currency' => 'PHP',
            ],
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
