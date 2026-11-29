<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'username' => Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', '.')->trim('.')->limit(20, '')->append('.'.fake()->unique()->numberBetween(10, 99999))->value(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Alumni,
            'status' => ApprovalStatus::Approved,
            'graduation_year' => fake()->numberBetween(2005, now()->year - 1),
            'major' => fake()->randomElement(['Informatics', 'Information Systems', 'Computer Engineering', 'Data Science']),
            'company' => fake()->company(),
            'position' => fake()->jobTitle(),
            'city' => fake()->randomElement(['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Semarang', 'Medan']),
            'bio' => fake()->sentence(14),
            'open_to_mentoring' => fake()->boolean(30),
            'privacy' => User::PRIVACY_DEFAULTS,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }

    public function student(): static
    {
        return $this->state(fn () => [
            'role' => Role::Student,
            'graduation_year' => now()->year + fake()->numberBetween(0, 4),
            'company' => null,
            'position' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }
}
