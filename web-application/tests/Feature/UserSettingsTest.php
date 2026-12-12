<?php

namespace Tests\Feature;

use App\Models\FarmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function preferences(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Updated Field User',
            'preferred_language' => 'en',
            'default_farm_profile_id' => null,
            'text_size' => 'standard',
        ], $overrides);
    }

    public function test_settings_require_authentication_and_support_every_role(): void
    {
        $this->get('/settings')->assertRedirect('/login');
        $this->patch('/settings', $this->preferences())->assertRedirect('/login');
        $this->put('/settings/password')->assertRedirect('/login');
        foreach (['farm_owner', 'monitoring_personnel', 'system_administrator'] as $role) {
            $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['role' => $role]);
            $this->actingAs($user)->get('/settings')->assertOk()
                ->assertSee('Language Preference')->assertSee('Security & Session')
                ->assertSee('href="'.route('settings.edit').'"', false);
        }
    }

    public function test_settings_tabs_and_sidebar_links_render_with_the_correct_active_state(): void
    {
        $user = User::factory()->create(['status' => 'active', 'role' => 'farm_owner']);
        $base = route('settings.edit');
        $profile = route('settings.edit', ['tab' => 'profile']);
        $this->actingAs($user)->get('/settings')->assertOk()->assertViewHas('activeTab', 'profile')
            ->assertSee('role="tablist"', false)
            ->assertSee('href="'.$profile.'" title="My Profile" aria-label="My Profile"', false)
            ->assertSee('class="sidebar-user" href="'.$profile.'"', false)
            ->assertSeeInOrder(['Advisory support', 'id="account-navigation">Account', 'href="'.$base.'"', 'Preliminary screening only'], false)
            ->assertDontSee('class="nav-link" href="'.$base.'"', false);

        foreach (['profile', 'preferences', 'security'] as $tab) {
            $response = $this->get('/settings?tab='.$tab)->assertOk()->assertViewHas('activeTab', $tab)
                ->assertSee('aria-selected="true"', false);
            $this->assertSame(3, substr_count($response->getContent(), 'role="tabpanel"'));
            $this->assertSame(2, substr_count($response->getContent(), ' hidden'));
        }
        $this->get('/settings?tab[]=invalid')->assertOk()->assertViewHas('activeTab', 'profile');
    }

    public function test_language_changes_persist_and_render_on_subsequent_requests(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create();
        foreach (['tl' => 'Piniling Wika', 'ceb' => 'Gipiling Pinulongan'] as $locale => $heading) {
            $this->actingAs($user)->patch('/settings', $this->preferences(['preferred_language' => $locale]))
                ->assertRedirect('/settings')->assertSessionHas('locale', $locale)
                ->assertCookie('bananashield_locale', $locale);
            $this->assertSame($locale, $user->fresh()->preferred_language);
            $this->get('/settings')->assertOk()->assertSee($heading)
                ->assertSee('lang="'.$locale.'"', false);
        }
    }

    public function test_invalid_preferences_and_nonexistent_farms_are_rejected(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create();
        $this->actingAs($user)->from('/settings?tab=profile')->patch('/settings', $this->preferences([
            'preferred_language' => 'invalid', 'text_size' => 'huge',
            'default_farm_profile_id' => 999999,
        ]))->assertSessionHasErrors(['preferred_language', 'text_size', 'default_farm_profile_id']);
        $this->get('/settings?tab=profile')->assertViewHas('activeTab', 'preferences');
        $this->assertSame('en', $user->fresh()->preferred_language);
        $this->assertSame('standard', $user->fresh()->text_size);
    }

    public function test_default_farm_preselects_screening_and_old_input_takes_precedence(): void
    {
        $farm = FarmProfile::create(['farm_name' => 'Default Farm']);
        $other = FarmProfile::create(['farm_name' => 'Other Farm']);
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['role' => 'monitoring_personnel', 'default_farm_profile_id' => $farm->id]);
        $this->actingAs($user)->get('/screenings/new')->assertOk()
            ->assertSee('value="'.$farm->id.'" selected', false);
        $this->withSession(['_old_input' => ['farm_profile_id' => $other->id]])->get('/screenings/new')
            ->assertSee('value="'.$other->id.'" selected', false)
            ->assertDontSee('value="'.$farm->id.'" selected', false);
    }

    public function test_default_farm_filters_reports_and_analytics_and_all_farms_overrides_it(): void
    {
        $farm = FarmProfile::create(['farm_name' => 'Default Farm']);
        $other = FarmProfile::create(['farm_name' => 'Other Farm']);
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['role' => 'farm_owner', 'default_farm_profile_id' => $farm->id]);
        foreach (['/monitoring', '/analytics'] as $url) {
            $this->actingAs($user)->get($url)->assertOk()->assertViewHas('selectedFarm', (string) $farm->id);
            $this->get($url.'?farm=')->assertOk()->assertViewHas('selectedFarm', '');
            $this->get($url.'?farm='.$other->id)->assertOk()->assertViewHas('selectedFarm', (string) $other->id);
        }
        $farm->delete();
        $this->assertNull($user->fresh()->default_farm_profile_id);
        $this->actingAs($user->fresh())->get('/analytics')->assertOk()->assertViewHas('selectedFarm', '');
    }

    public function test_preferences_update_name_and_text_size_without_changing_email_or_role(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['role' => 'monitoring_personnel']);
        $farm = FarmProfile::create(['farm_name' => 'Preferred Farm']);
        $this->actingAs($user)->patch('/settings', $this->preferences([
            'text_size' => 'large', 'default_farm_profile_id' => $farm->id,
            'email' => 'unwanted@example.test', 'role' => 'system_administrator',
        ]))->assertRedirect('/settings');
        $updated = $user->fresh();
        $this->assertSame('Updated Field User', $updated->name);
        $this->assertSame($user->email, $updated->email);
        $this->assertSame('monitoring_personnel', $updated->role);
        $this->assertSame($farm->id, $updated->defaultFarmProfile->id);
        $this->get('/settings')->assertOk()->assertSee('class="text-size-large"', false);
        $this->patch('/settings', $this->preferences())->assertRedirect();
        $this->assertNull($user->fresh()->default_farm_profile_id);
        $this->get('/settings')->assertDontSee('class="text-size-large"', false);
    }

    public function test_password_changes_require_the_current_password_and_strong_confirmation(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['password' => 'OriginalPass!123']);
        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'wrong', 'password' => 'NewSecurePass!456',
            'password_confirmation' => 'NewSecurePass!456',
        ])->assertSessionHasErrorsIn('password', ['current_password']);
        $this->get('/settings?tab=profile')->assertViewHas('activeTab', 'security');
        $this->assertTrue(Hash::check('OriginalPass!123', $user->fresh()->password));
        $this->put('/settings/password', [
            'current_password' => 'OriginalPass!123', 'password' => 'weak', 'password_confirmation' => 'different',
        ])->assertSessionHasErrorsIn('password', ['password']);
        $this->put('/settings/password', [
            'current_password' => 'OriginalPass!123', 'password' => 'NewSecurePass!456',
            'password_confirmation' => 'NewSecurePass!456',
        ])->assertRedirect('/settings')->assertSessionHas('success')->assertSessionHas('settings_tab', 'security');
        $this->get('/settings')->assertViewHas('activeTab', 'security');
        $this->assertTrue(Hash::check('NewSecurePass!456', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_can_switch_language_and_cookie_is_used_without_a_session_preference(): void
    {
        $this->from('/login')->post('/locale', ['locale' => 'tl'])->assertRedirect('/login')
            ->assertSessionHas('locale', 'tl')->assertCookie('bananashield_locale', 'tl');
        $this->get('/login')->assertOk()->assertSee('Mag-sign in sa BananaShield');
        $this->flushSession();
        $this->withCookie('bananashield_locale', 'ceb')->get('/login')->assertOk()->assertSee('Pag-sign in sa BananaShield');
        $this->flushSession();
        $this->withCookie('bananashield_locale', 'invalid')->get('/login')->assertOk()->assertSee('Sign in to BananaShield');
        $this->post('/locale', ['locale' => 'invalid'])->assertSessionHasErrors('locale');
    }

    public function test_authenticated_preference_wins_over_session_and_cookie(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['preferred_language' => 'ceb']);
        $this->actingAs($user)->withSession(['locale' => 'tl'])->withCookie('bananashield_locale', 'en')
            ->get('/settings')->assertOk()->assertSee('Gipiling Pinulongan');
        $this->post('/locale', ['locale' => 'tl'])->assertRedirect();
        $this->assertSame('tl', $user->fresh()->preferred_language);
    }

    public function test_main_workflows_render_in_each_supported_language(): void
    {
        foreach (['en', 'tl', 'ceb'] as $locale) {
            $user = User::factory()->create([
                'role' => 'monitoring_personnel', 'status' => 'active', 'preferred_language' => $locale,
            ]);
            $case = \App\Models\PlantCase::create([
                'case_number' => 'SETTINGS-'.$locale, 'submitted_by' => $user->id,
                'screening_path' => 'auto_detected', 'observed_at' => now()->toDateString(),
            ]);
            foreach (['/dashboard', '/screenings/new', '/monitoring', '/cases/'.$case->id, '/advisories'] as $url) {
                $this->actingAs($user)->get($url)->assertOk()->assertSee('lang="'.$locale.'"', false);
            }
            $user->update(['role' => 'farm_owner']);
            $this->actingAs($user)->get('/analytics')->assertOk()->assertSee('lang="'.$locale.'"', false);
        }
    }
}
