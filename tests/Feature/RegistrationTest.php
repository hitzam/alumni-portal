<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\User;
use App\Notifications\NewRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Portal Alumni HIMAFORKA');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk()->assertSee('Join the portal');
    }

    public function test_new_registration_is_pending_and_admins_are_told(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->post('/register', [
            'role' => 'alumni',
            'name' => 'Sari Lestari',
            'username' => 'Sari.L',
            'email' => 'sari@example.com',
            'graduation_year' => 2019,
            'major' => 'Informatics',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
        ])->assertRedirect();

        $user = User::query()->where('email', 'sari@example.com')->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $user->status);
        $this->assertSame('sari.l', $user->username);
        Notification::assertSentTo($admin, NewRegistration::class);
    }

    public function test_registering_as_admin_is_not_allowed(): void
    {
        $this->post('/register', [
            'role' => 'admin',
            'name' => 'Sneaky',
            'username' => 'sneaky',
            'email' => 'sneaky@example.com',
            'graduation_year' => 2019,
            'major' => 'Informatics',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_pending_member_is_sent_to_waiting_room(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)->get('/directory')->assertRedirect(route('account.pending'));
        $this->actingAs($user)->get(route('account.pending'))->assertOk()->assertSee('almost in');
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    }

    public function test_unverified_member_must_verify_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/jobs')->assertRedirect(route('verification.notice'));
    }

    public function test_approved_member_sees_member_home(): void
    {
        $user = User::factory()->create(['name' => 'Rina Putri']);

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Welcome back, Rina');
    }
}
