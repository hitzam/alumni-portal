<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Filament\Actions\ReviewActions;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Widgets\ReviewQueueStats;
use App\Models\Comment;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\News;
use App\Models\Question;
use App\Models\User;
use App\Notifications\ContentReviewed;
use App\Notifications\RegistrationReviewed;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertOk();

        // Dashboard widgets load lazily, so render the review-queue widget directly.
        User::factory()->pending()->count(2)->create();
        Livewire::actingAs($admin)->test(ReviewQueueStats::class)
            ->assertSee('Review queue')
            ->assertSee('Members waiting for approval');
    }

    public function test_pending_admin_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->pending()->create())->get('/admin')->assertForbidden();
    }

    public function test_every_admin_page_renders(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->pending()->create();
        Event::factory()->pending()->create();
        JobPosting::factory()->pending()->create();
        $question = Question::factory()->create();
        News::factory()->create();
        Comment::factory()->for($question)->create();

        $this->actingAs($admin);

        foreach (['users', 'events', 'job-postings', 'questions', 'comments', 'news', 'reports'] as $slug) {
            $this->get("/admin/{$slug}")->assertOk();
        }

        $this->get('/admin/news/create')->assertOk();
        $this->get('/admin/users/'.User::query()->where('status', 'pending')->first()->username.'/edit')->assertOk();
        $this->get('/admin/events/'.Event::first()->id.'/edit')->assertOk();
        $this->get('/admin/job-postings/'.JobPosting::first()->id.'/edit')->assertOk();
    }

    public function test_approving_a_registration_emails_the_member(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->pending()->create();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callAction(TestAction::make('approve')->table($member));

        $this->assertSame(ApprovalStatus::Approved, $member->fresh()->status);
        $this->assertNotNull($member->fresh()->approved_at);
        Notification::assertSentTo($member, RegistrationReviewed::class, fn ($n) => $n->approved);
    }

    public function test_rejecting_content_tells_the_author(): void
    {
        Notification::fake();
        $job = JobPosting::factory()->pending()->create();

        ReviewActions::reject($job, 'Missing salary range');

        $this->assertSame(ApprovalStatus::Rejected, $job->fresh()->status);
        Notification::assertSentTo($job->user, ContentReviewed::class);
    }

    public function test_news_body_is_sanitised_and_drafts_are_hidden(): void
    {
        $news = News::factory()->create(['body' => '<p>Hi</p><script>alert(1)</script>']);
        $draft = News::factory()->draft()->create();

        $this->assertStringNotContainsString('<script', $news->body);
        $this->get(route('news.show', $news))->assertOk();
        $this->get(route('news.show', $draft))->assertNotFound();
        $this->get('/news')->assertOk()->assertSee($news->title);
    }
}
