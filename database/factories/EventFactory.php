<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+3 days', '+3 months');

        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Alumni Reunion', 'Career Talk: Breaking into Tech', 'Student Mentoring Day', 'Alumni Futsal Night', 'Startup Sharing Session']),
            'description' => fake()->paragraphs(2, true),
            'location' => fake()->randomElement(['Online', 'Campus Hall B', 'Auditorium', fake()->city()]),
            'starts_at' => $start,
            'ends_at' => (clone $start)->modify('+2 hours'),
            'capacity' => fake()->optional()->numberBetween(20, 200),
            'status' => ApprovalStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }
}
