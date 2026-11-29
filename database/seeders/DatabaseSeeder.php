<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\News;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development (`make seed`). Never run this on the live site.
 * All demo accounts use the password "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Portal Admin',
            'username' => 'admin',
            'email' => 'admin@example.com',
        ]);

        $alumni = User::factory()->create([
            'name' => 'Rina Putri',
            'username' => 'rina.p',
            'email' => 'alumni@example.com',
            'graduation_year' => 2015,
            'major' => 'Informatics',
            'open_to_mentoring' => true,
        ]);

        $student = User::factory()->student()->create([
            'name' => 'Dimas Saputra',
            'username' => 'dimas.s',
            'email' => 'student@example.com',
            'major' => 'Informatics',
        ]);

        $others = User::factory(30)->create();
        $students = User::factory(8)->student()->create();
        User::factory(4)->pending()->create();
        User::factory(2)->student()->pending()->create();

        News::factory(5)->for($admin)->create();
        News::factory()->draft()->for($admin)->create();

        Event::factory(4)->recycle($others)->create();
        Event::factory()->for($admin)->create(['title' => 'Annual Alumni Reunion']);
        Event::factory()->pending()->for($alumni)->create(['title' => 'Alumni Futsal Night']);

        JobPosting::factory(8)->recycle($others)->create();
        JobPosting::factory()->pending()->for($alumni)->create(['title' => 'Backend Engineer', 'company' => 'Nusa Digital']);
        JobPosting::factory()->expired()->recycle($others)->create();

        $questions = Question::factory(5)->recycle($students)->create();
        $questions->push(Question::factory()->for($student)->create([
            'title' => 'How do I prepare for a data science internship?',
            'body' => "I'm in my third year and want to apply for data science internships next summer. Which skills should I focus on? @rina.p I'd love your view.",
            'tags' => ['Career', 'Internship'],
        ]));
        Question::factory()->pending()->for($student)->create(['title' => 'Which electives help most for a finance career?']);

        foreach ($questions as $question) {
            $answers = Comment::factory(fake()->numberBetween(0, 3))
                ->for($question)
                ->recycle($others->push($alumni))
                ->create();

            $answers->each(fn (Comment $answer) => fake()->boolean(40) && Comment::factory()
                ->for($question)
                ->for($question->user)
                ->create(['parent_id' => $answer->id, 'body' => 'Thank you, that helps a lot!']));
        }

        $this->command?->info('Demo accounts (password "password"): admin@example.com, alumni@example.com, student@example.com');
    }
}
