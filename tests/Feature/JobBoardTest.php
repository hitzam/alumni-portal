<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_approved_open_jobs_are_listed(): void
    {
        $viewer = User::factory()->create();
        JobPosting::factory()->create(['title' => 'Open Role']);
        JobPosting::factory()->expired()->create(['title' => 'Old Role']);
        JobPosting::factory()->pending()->create(['title' => 'Waiting Role']);

        $this->actingAs($viewer)->get('/jobs')
            ->assertOk()
            ->assertSee('Open Role')
            ->assertDontSee('Old Role')
            ->assertDontSee('Waiting Role');
    }

    public function test_expired_and_pending_jobs_are_hidden_from_others(): void
    {
        $viewer = User::factory()->create();
        $expired = JobPosting::factory()->expired()->create();
        $pending = JobPosting::factory()->pending()->create();

        $this->actingAs($viewer)->get(route('jobs.show', $expired))->assertForbidden();
        $this->actingAs($viewer)->get(route('jobs.show', $pending))->assertForbidden();
        $this->actingAs($pending->user)->get(route('jobs.show', $pending))->assertOk()->assertSee('Pending review');
    }

    public function test_alumni_post_is_pending_and_sanitised(): void
    {
        $alumni = User::factory()->create();

        $this->actingAs($alumni)->post('/jobs', [
            'title' => 'Backend Engineer',
            'company' => 'Nusa Digital',
            'location' => 'Jakarta',
            'employment_type' => 'full-time',
            'description' => 'Join us! <script>alert(1)</script><b>Great team</b>',
            'apply_email' => 'jobs@example.com',
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertRedirect();

        $job = JobPosting::query()->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $job->status);
        $this->assertStringNotContainsString('<script', $job->description);
        $this->assertStringContainsString('<b>Great team</b>', $job->description);
    }

    public function test_students_cannot_post_jobs(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/jobs/create')->assertForbidden();
    }

    public function test_javascript_links_are_rejected(): void
    {
        $alumni = User::factory()->create();

        $this->actingAs($alumni)->post('/jobs', [
            'title' => 'X', 'company' => 'Y', 'location' => 'Z', 'employment_type' => 'contract',
            'description' => 'Desc', 'apply_url' => 'javascript:alert(1)',
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertSessionHasErrors('apply_url');
    }

    public function test_editing_an_approved_post_sends_it_back_for_review(): void
    {
        $job = JobPosting::factory()->create();

        $this->actingAs($job->user)->put(route('jobs.update', $job), [
            'title' => 'New title', 'company' => $job->company, 'location' => $job->location,
            'employment_type' => $job->employment_type->value, 'description' => 'Updated',
            'apply_url' => 'https://example.com', 'deadline' => now()->addWeek()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(ApprovalStatus::Pending, $job->fresh()->status);
    }
}
