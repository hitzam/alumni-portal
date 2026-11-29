<?php

namespace Tests\Feature;

use App\Livewire\Directory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_lists_approved_alumni_only(): void
    {
        $viewer = User::factory()->create();
        User::factory()->create(['name' => 'Visible Alumnus']);
        User::factory()->pending()->create(['name' => 'Pending Person']);
        User::factory()->student()->create(['name' => 'Some Student']);

        $this->actingAs($viewer)->get('/directory')->assertOk();

        Livewire::actingAs($viewer)->test(Directory::class)
            ->assertSee('Visible Alumnus')
            ->assertDontSee('Pending Person')
            ->assertDontSee('Some Student');
    }

    public function test_hidden_fields_are_not_shown_searchable_or_filterable(): void
    {
        $viewer = User::factory()->create();
        User::factory()->create([
            'name' => 'Private Person',
            'company' => 'Secret Corp',
            'city' => 'Hidden City',
            'privacy' => ['company' => false, 'city' => false] + User::PRIVACY_DEFAULTS,
        ]);

        Livewire::actingAs($viewer)->test(Directory::class)
            ->assertSee('Private Person')
            ->assertDontSee('Secret Corp')
            ->assertDontSee('Hidden City')
            ->set('search', 'Secret')
            ->assertDontSee('Private Person')
            ->set('search', '')
            ->set('company', 'Secret Corp')
            ->assertDontSee('Private Person');
    }

    public function test_public_fields_are_searchable(): void
    {
        $viewer = User::factory()->create();
        User::factory()->create(['name' => 'Open Person', 'company' => 'Nusa Digital']);
        User::factory()->create(['name' => 'Someone Else', 'company' => 'Other Co']);

        Livewire::actingAs($viewer)->test(Directory::class)
            ->set('search', 'Nusa')
            ->assertSee('Open Person')
            ->assertDontSee('Someone Else');
    }

    public function test_profile_page_respects_privacy(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create([
            'phone' => '+62 811 0000',
            'privacy' => ['phone' => false, 'email' => false] + User::PRIVACY_DEFAULTS,
        ]);

        $this->actingAs($viewer)->get(route('members.show', $member))
            ->assertOk()
            ->assertDontSee('+62 811 0000')
            ->assertDontSee($member->email);

        // Members always see their own fields.
        $this->actingAs($member)->get(route('members.show', $member))->assertSee('+62 811 0000');
    }

    public function test_member_can_update_privacy(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'graduation_year' => 2015,
            'major' => 'Informatics',
            'company' => 'Acme',
            'phone' => '0812',
            'privacy' => ['phone' => '1', 'company' => '1'],
        ])->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->privacy['phone']);
        $this->assertTrue($user->privacy['company']);
        $this->assertFalse($user->privacy['city']);
        $this->assertFalse($user->privacy['email']);
    }
}
