<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobPosting>
 */
class JobPostingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Junior Frontend Developer', 'Backend Engineer', 'Data Analyst Intern', 'Product Designer', 'QA Engineer', 'IT Support']),
            'company' => fake()->company(),
            'location' => fake()->randomElement(['Jakarta', 'Bandung', 'Remote', 'Surabaya']),
            'employment_type' => fake()->randomElement(EmploymentType::cases()),
            'description' => fake()->paragraphs(3, true),
            'apply_url' => fake()->url(),
            'deadline' => fake()->dateTimeBetween('+1 week', '+2 months'),
            'status' => ApprovalStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['deadline' => now()->subDay()]);
    }
}
