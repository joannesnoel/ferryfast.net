<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Operator;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::PASSENGER,
            'status' => 'active',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);
    }

    public function owner(Operator $operator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => $operator?->id ?? Operator::factory(),
            'role' => UserRole::OWNER,
        ]);
    }

    public function manager(Operator $operator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => $operator?->id ?? Operator::factory(),
            'role' => UserRole::MANAGER,
        ]);
    }

    public function agent(Operator $operator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => $operator?->id ?? Operator::factory(),
            'role' => UserRole::AGENT,
        ]);
    }

    public function passenger(): static
    {
        return $this->state(fn (array $attributes) => [
            'operator_id' => null,
            'role' => UserRole::PASSENGER,
        ]);
    }
}
