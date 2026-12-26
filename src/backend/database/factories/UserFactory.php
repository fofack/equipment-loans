<?php

namespace Database\Factories;

use App\Models\Enums\UserRole;
use App\Models\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Mot de passe utilisé par la factory.
     */
    protected static ?string $password;

    /**
     * État par défaut du modèle.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::ACTIVE,
            'role' => UserRole::MEMBER,
            'remember_token' => Str::random(10),
        ];
    }

    public function manager(): static
    {
        return $this->state(['role' => UserRole::MANAGER]);
    }

    public function invited(): static
    {
        return $this->state(['status' => UserStatus::INVITED, 'password' => null, 'email_verified_at' => null]);
    }

    public function disabled(): static
    {
        return $this->state(['status' => UserStatus::DISABLED]);
    }

    /**
     * Adresse courriel non vérifiée.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
