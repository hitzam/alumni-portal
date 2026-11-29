<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'title' => fake()->randomElement([
                'How do I prepare for a data science internship?',
                'Is a master’s degree abroad worth it?',
                'Tips for writing a first CV with no work experience?',
                'Which electives help most for a software career?',
            ]),
            'body' => fake()->paragraphs(2, true),
            'tags' => fake()->randomElements(Question::TAGS, 2),
            'status' => ApprovalStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }
}
