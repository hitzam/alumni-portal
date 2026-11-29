<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\ReportStatus;
use App\Filament\Resources\Reports\ReportResource;
use App\Livewire\ReportButton;
use App\Livewire\RsvpButton;
use App\Models\Comment;
use App\Models\Event;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alumni_event_needs_approval_but_admin_event_is_live(): void
    {
        $alumni = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $payload = [
            'title' => 'Alumni Futsal Night',
            'description' => 'Bring shoes.',
            'location' => 'Campus field',
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($alumni)->post('/events', $payload)->assertRedirect();
        $this->actingAs($admin)->post('/events', ['title' => 'Reunion'] + $payload)->assertRedirect();

        $this->assertSame(ApprovalStatus::Pending, Event::query()->where('user_id', $alumni->id)->first()->status);
        $this->assertSame(ApprovalStatus::Approved, Event::query()->where('user_id', $admin->id)->first()->status);
    }

    public function test_students_cannot_create_events(): void
    {
        $this->actingAs(User::factory()->student()->create())->get('/events/create')->assertForbidden();
    }

    public function test_rsvp_toggles_and_respects_capacity(): void
    {
        $event = Event::factory()->create(['capacity' => 1]);
        $first = User::factory()->create();
        $second = User::factory()->student()->create();

        Livewire::actingAs($first)->test(RsvpButton::class, ['event' => $event])->call('toggle');
        $this->assertTrue($event->attendees()->whereKey($first->id)->exists());

        Livewire::actingAs($second)->test(RsvpButton::class, ['event' => $event])
            ->call('toggle')
            ->assertHasErrors('rsvp');

        Livewire::actingAs($first)->test(RsvpButton::class, ['event' => $event])->call('toggle');
        $this->assertSame(0, $event->attendees()->count());

        $this->actingAs($first)->get(route('events.show', $event))->assertOk();
    }

    public function test_member_can_report_and_admin_can_take_it_down(): void
    {
        $comment = Comment::factory()->create();
        $reporter = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($reporter)
            ->test(ReportButton::class, ['type' => 'comment', 'targetId' => $comment->id])
            ->set('reason', 'spam')
            ->call('submit')
            ->assertSet('sent', true);

        $report = Report::query()->firstOrFail();
        $this->assertTrue($report->reportable->is($comment));

        $this->actingAs($admin);
        ReportResource::takeDown($report);

        $this->assertTrue($comment->fresh()->is_hidden);
        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
        $this->assertSame(0, $comment->question->answers()->count());
    }

    public function test_report_rejects_unknown_types(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(ReportButton::class, ['type' => 'App\\Models\\User', 'targetId' => 1])
            ->assertNotFound();
    }
}
