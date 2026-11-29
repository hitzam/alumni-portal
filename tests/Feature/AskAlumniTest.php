<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Filament\Actions\ReviewActions;
use App\Livewire\QuestionThread;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use App\Notifications\MentionedInComment;
use App\Support\Html;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AskAlumniTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_question_waits_for_approval(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->create();

        $this->actingAs($student)->post('/ask', [
            'title' => 'How do I prepare for an internship?',
            'body' => 'Any tips?',
            'tags' => ['Career'],
        ])->assertRedirect();

        $question = Question::query()->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $question->status);
        $this->actingAs($other)->get(route('questions.show', $question))->assertForbidden();
        $this->actingAs($other)->get('/ask')->assertDontSee('How do I prepare');
    }

    public function test_alumni_cannot_ask_questions(): void
    {
        $this->actingAs(User::factory()->create())->get('/ask/create')->assertForbidden();
    }

    public function test_answer_with_mention_queues_email_to_mentioned_member(): void
    {
        Notification::fake();
        $question = Question::factory()->create();
        $alumni = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'sari.l']);
        $pending = User::factory()->pending()->create(['username' => 'budi.s']);

        Livewire::actingAs($alumni)
            ->test(QuestionThread::class, ['question' => $question])
            ->set('body', 'Great question. @sari.l and @budi.s know more. @nobody.here too.')
            ->call('postAnswer')
            ->assertHasNoErrors();

        $this->assertSame(1, Comment::query()->count());
        Notification::assertSentTo($mentioned, MentionedInComment::class);
        Notification::assertNotSentTo($pending, MentionedInComment::class);
        Notification::assertNotSentTo($alumni, MentionedInComment::class);
        $this->assertContains('mail', (new MentionedInComment(Comment::first()))->via($mentioned));
        $this->assertInstanceOf(ShouldQueue::class, new MentionedInComment(Comment::first()));
    }

    public function test_mentions_in_a_question_are_sent_when_it_is_approved(): void
    {
        Notification::fake();
        $mentioned = User::factory()->create(['username' => 'rina.p']);
        $question = Question::factory()->pending()->create(['body' => 'Hi @rina.p, can you help?']);

        Notification::assertNothingSentTo($mentioned);

        ReviewActions::approve($question);

        Notification::assertSentTo($mentioned, MentionedInComment::class);
    }

    public function test_mention_autocomplete_returns_approved_members(): void
    {
        $alumni = User::factory()->create();
        User::factory()->create(['username' => 'sari.l', 'name' => 'Sari Lestari']);
        User::factory()->pending()->create(['username' => 'sarah.p']);
        $question = Question::factory()->create();

        $component = Livewire::actingAs($alumni)->test(QuestionThread::class, ['question' => $question]);
        $results = $component->instance()->searchMembers('sar');

        $this->assertSame(['sari.l'], array_column($results, 'username'));
    }

    public function test_replies_and_rendering_are_safe(): void
    {
        $question = Question::factory()->create();
        $alumni = User::factory()->create(['username' => 'rina.p']);
        $answer = Comment::factory()->for($question)->create(['body' => 'Hello <img src=x onerror=alert(1)> @rina.p']);

        $this->assertStringNotContainsString('onerror', $answer->body);
        $this->assertStringContainsString('class="mention"', Html::linkMentions($answer->body));

        Livewire::actingAs($alumni)
            ->test(QuestionThread::class, ['question' => $question])
            ->call('startReply', $answer->id)
            ->set('replyBody', 'Thanks!')
            ->call('postReply')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['parent_id' => $answer->id]);
        $this->actingAs($alumni)->get(route('questions.show', $question))->assertOk()->assertSee('Thanks!');
    }

    public function test_cannot_answer_a_pending_question(): void
    {
        $question = Question::factory()->pending()->create();

        Livewire::actingAs($question->user)
            ->test(QuestionThread::class, ['question' => $question])
            ->set('body', 'Answering my own pending question')
            ->call('postAnswer')
            ->assertForbidden();
    }

    public function test_mention_parser(): void
    {
        $this->assertSame(['sari.l', 'budi_s'], Html::mentions('Hi @sari.l. and @Budi_S, email me@example.com')->all());
    }
}
