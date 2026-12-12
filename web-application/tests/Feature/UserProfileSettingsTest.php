<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function activeUser(array $attributes = []): User
    {
        return User::factory()->state([
            'status' => 'active', 'role' => 'monitoring_personnel',
            'preferred_language' => 'en', 'text_size' => 'standard',
        ])->create($attributes);
    }

    public static function settingsRoles(): array
    {
        return [
            'owner' => ['farm_owner', 'Farm Owner'],
            'personnel' => ['monitoring_personnel', 'Monitoring Personnel'],
            'administrator' => ['system_administrator', 'System Administrator'],
        ];
    }

    #[DataProvider('settingsRoles')]
    public function test_users_can_view_create_and_update_their_own_profile(string $role, string $label): void
    {
        $user = $this->activeUser(['name' => 'Field User', 'role' => $role]);
        $this->actingAs($user)->get('/settings')->assertOk()
            ->assertSee('My Profile')
            ->assertSee('value="Field User"', false)
            ->assertSee('readonly value="'.$user->email.'"', false)
            ->assertSee('readonly value="'.$label.'"', false);
        $this->assertDatabaseCount('user_profiles', 0);

        $this->patch('/settings/profile', ['name' => 'Élia Cruz', 'contact_no' => '+63 917-123-4567'])
            ->assertRedirect('/settings')->assertSessionHas('success', 'Profile saved.')->assertSessionHas('settings_tab', 'profile');
        $profile = $user->profile()->firstOrFail();
        $this->assertSame('+63 917-123-4567', $profile->contact_no);
        $this->assertSame('Élia Cruz', $user->fresh()->name);
        $this->get('/settings')->assertOk()
            ->assertSee('aria-label="My Profile">ÉL</a>', false)
            ->assertSee('<strong>Élia Cruz</strong>', false)
            ->assertSee('value="+63 917-123-4567"', false);

        $this->patch('/settings/profile', ['name' => 'Elia Santos', 'contact_no' => '09181234567'])
            ->assertRedirect('/settings');
        $this->assertSame('09181234567', $profile->fresh()->contact_no);
        $this->assertSame('Elia Santos', $user->fresh()->name);

        $this->patch('/settings/profile', ['name' => 'Elia Santos'])->assertRedirect('/settings');
        $this->assertSame('09181234567', $profile->fresh()->contact_no);
        $this->patch('/settings/profile', ['name' => 'Elia Santos', 'contact_no' => ''])
            ->assertRedirect('/settings');
        $this->assertNull($profile->fresh()->contact_no);
        $this->assertDatabaseCount('user_profiles', 1);
    }

    public function test_invalid_profile_inputs_display_errors_and_leave_the_profile_intact(): void
    {
        $user = $this->activeUser(['name' => 'Field User']);
        $profile = $user->profile()->create(['contact_no' => '09171234567']);
        $this->actingAs($user)->from('/settings')->patch('/settings/profile', [
            'name' => str_repeat('a', 121),
            'contact_no' => str_repeat('1', 33),
        ])->assertRedirect('/settings')->assertSessionHasErrorsIn('profile', ['name', 'contact_no']);

        $this->patch('/settings/profile', ['name' => 'New Field User', 'contact_no' => 'call123'])
            ->assertRedirect('/settings')->assertSessionHasErrorsIn('profile', [
                'contact_no' => 'Enter 7 to 15 digits. You can start with + and use spaces or hyphens between digits.',
            ]);
        $this->get('/settings?tab=security')->assertOk()->assertViewHas('activeTab', 'profile')->assertSee('Enter 7 to 15 digits.');

        $this->patch('/settings/profile', ['name' => ['Invalid'], 'contact_no' => ['Invalid']])
            ->assertRedirect('/settings')->assertSessionHasErrorsIn('profile', ['name', 'contact_no']);
        $this->get('/settings')->assertOk()->assertSee('aria-invalid="true"', false);
        $this->assertSame('Field User', $user->fresh()->name);
        $this->assertSame('09171234567', $profile->fresh()->contact_no);
    }

    public function test_profile_requests_only_use_the_authenticated_account_and_allowed_fields(): void
    {
        $this->patch('/settings/profile', ['name' => 'Guest'])->assertRedirect('/login');
        $user = $this->activeUser();
        $other = $this->activeUser(['name' => 'Other User', 'role' => 'farm_owner']);
        $otherProfile = $other->profile()->create(['contact_no' => '09170000000']);

        $this->actingAs($user)->get('/settings?user_id='.$other->id)
            ->assertOk()->assertDontSee($other->email)->assertDontSee('09170000000');
        $this->patch('/settings/profile', [
            'name' => 'My Updated Name',
            'contact_no' => '09171111111',
            'role' => 'system_administrator',
            'email' => 'different@example.test',
            'preferred_language' => 'ceb',
            'user_id' => $other->id,
            'id' => $otherProfile->id,
        ])->assertRedirect('/settings');

        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'name' => 'My Updated Name', 'role' => 'monitoring_personnel',
            'email' => $user->email, 'preferred_language' => 'en',
        ]);
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id, 'contact_no' => '09171111111', 'preferred_language' => 'en',
        ]);
        $this->assertSame('Other User', $other->fresh()->name);
        $this->assertSame('09170000000', $otherProfile->fresh()->contact_no);
        $this->assertDatabaseCount('user_profiles', 2);
    }

    public function test_saving_preferences_without_a_name_preserves_the_profile(): void
    {
        $user = $this->activeUser(['name' => 'Field User']);
        $profile = $user->profile()->create(['contact_no' => '09171234567']);

        $response = $this->actingAs($user)->get('/settings?tab=preferences')->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'name="name"'));
        $this->actingAs($user)->patch('/settings', [
            'preferred_language' => 'tl', 'default_farm_profile_id' => null, 'text_size' => 'large',
        ])->assertRedirect('/settings')->assertSessionHas('success', 'Na-save ang mga setting.')
            ->assertSessionHas('settings_tab', 'preferences');
        $this->get('/settings')->assertViewHas('activeTab', 'preferences');
        $this->assertSame('Field User', $user->fresh()->name);
        $this->assertSame('09171234567', $profile->fresh()->contact_no);
        $this->assertSame('large', $user->fresh()->text_size);
    }

    public function test_settings_logout_form_requires_csrf_and_ends_the_session(): void
    {
        // Laravel bypasses CSRF verification in the testing environment by default.
        $this->app->detectEnvironment(fn () => 'local');
        $user = $this->activeUser();
        $token = str()->random(40);
        $this->actingAs($user)->withSession(['_token' => $token, 'logout_test' => true])
            ->get('/settings')->assertOk()->assertSeeInOrder([
                'id="session-heading"', 'method="POST" action="'.route('logout').'"',
                'name="_token" value="'.$token.'"', '>Log Out</button>',
            ], false);

        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout', ['_token' => $token])->assertRedirect('/login')
            ->assertSessionMissing('logout_test')
            ->assertSessionHas('_token', fn ($newToken) => $newToken !== $token)
            ->assertSessionHas('success', 'You have been signed out safely.');
        $this->assertGuest();
        $this->get('/settings')->assertRedirect('/login');
    }

    public static function profileTranslations(): array
    {
        return [
            'English' => ['en', 'My Profile', 'Phone number', 'Assigned role', 'Save profile', 'Session',
                'Log Out', 'Log out to end your current session on this device.', 'Profile saved.', 'Enter 7 to 15 digits.'],
            'Tagalog' => ['tl', 'Aking Profile', 'Numero ng telepono', 'Itinalagang tungkulin', 'I-save ang profile',
                'Sesyon', 'Mag-log out', 'Mag-log out para tapusin ang kasalukuyang sesyon sa device na ito.',
                'Na-save ang profile.', 'Maglagay ng 7 hanggang 15 digit.'],
            'Cebuano' => ['ceb', 'Akong Profile', 'Numero sa telepono', 'Gihatag nga tahas', 'I-save ang profile',
                'Sesyon', 'Pag-log out', 'Pag-log out aron tapuson ang sesyon sa maong device.',
                'Na-save ang profile.', 'Pagsulod og 7 hangtod 15 ka digit.'],
        ];
    }

    #[DataProvider('profileTranslations')]
    public function test_profile_and_logout_render_in_each_language(
        string $locale,
        string $profile,
        string $phone,
        string $role,
        string $save,
        string $session,
        string $logout,
        string $logoutHelp,
        string $success,
        string $phoneError,
    ): void {
        $user = $this->activeUser(['preferred_language' => $locale, 'text_size' => 'large']);
        $this->actingAs($user)->get('/settings')->assertOk()
            ->assertSee('lang="'.$locale.'" class="text-size-large"', false)
            ->assertSeeInOrder([$profile, $phone, $role, $save, $session, $logoutHelp, $logout]);

        $this->patch('/settings/profile', ['name' => 'Field User'])->assertRedirect('/settings')
            ->assertSessionHas('success', $success);
        $this->get('/settings')->assertOk()->assertSee($success);
        $this->from('/settings')->patch('/settings/profile', ['name' => 'Field User', 'contact_no' => 'invalid'])
            ->assertRedirect('/settings')->assertSessionHasErrorsIn('profile', ['contact_no']);
        $this->get('/settings')->assertOk()->assertSee($phoneError);
    }
}
