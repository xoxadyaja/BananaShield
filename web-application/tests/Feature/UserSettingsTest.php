<?php

namespace Tests\Feature;

use App\Models\FarmProfile;
use App\Models\AuditLog;
use App\Models\PlantCase;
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
                ->assertSee('Language Preference')->assertSee('Change Password')->assertSee('Sign out')
                ->assertSee('href="'.route('settings.edit').'"', false);
        }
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
        $this->actingAs($user)->patch('/settings', $this->preferences([
            'preferred_language' => 'invalid', 'text_size' => 'huge',
            'default_farm_profile_id' => 999999,
        ]))->assertSessionHasErrors(['preferred_language', 'text_size', 'default_farm_profile_id']);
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

    public function test_monitoring_personnel_can_save_field_workflow_and_dashboard_reminder_preferences(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create([
            'role' => 'monitoring_personnel',
        ]);

        $this->actingAs($user)->patch('/settings', $this->preferences([
            'preferred_image_source' => 'upload',
            'notify_advisory_updates' => '1',
            'notify_review_updates' => '0',
            'notify_follow_up_reminders' => '1',
        ]))->assertRedirect('/settings');

        $updated = $user->fresh();
        $this->assertSame('upload', $updated->preferred_image_source);
        $this->assertSame([
            'advisory_updates' => true,
            'review_updates' => false,
            'follow_up_reminders' => true,
        ], $updated->notification_preferences);
        $this->actingAs($updated)->get('/settings')->assertOk()
            ->assertSee('Camera &amp; uploads', false)
            ->assertSee('Dashboard reminders');
        $this->get('/screenings/new')->assertOk()
            ->assertSee('data-image-picker="upload"', false);
    }

    public function test_monitoring_personnel_dashboard_respects_their_selected_reminders(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create([
            'role' => 'monitoring_personnel',
            'notification_preferences' => [
                'advisory_updates' => false,
                'review_updates' => true,
                'follow_up_reminders' => true,
            ],
        ]);
        PlantCase::create([
            'case_number' => 'REMINDER-REVIEWED', 'submitted_by' => $user->id,
            'screening_path' => 'auto_detected', 'observed_at' => now()->toDateString(),
            'review_status' => 'reviewed', 'reviewed_at' => now(),
        ]);
        PlantCase::create([
            'case_number' => 'REMINDER-FOLLOW-UP', 'submitted_by' => $user->id,
            'screening_path' => 'auto_detected', 'observed_at' => now()->toDateString(),
            'review_status' => 'needs_follow_up',
        ]);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Field reminders')->assertSee('Owner review updates')->assertSee('Follow-up reminders')
            ->assertDontSee('Advisory updates');

        $user->update(['notification_preferences' => [
            'advisory_updates' => false,
            'review_updates' => false,
            'follow_up_reminders' => false,
        ]]);
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk()->assertDontSee('Field reminders');
    }

    public function test_farm_owner_can_save_and_use_review_reminder_preferences(): void
    {
        $owner = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create([
            'role' => 'farm_owner',
        ]);
        PlantCase::create([
            'case_number' => 'OWNER-PENDING', 'submitted_by' => $owner->id,
            'screening_path' => 'auto_detected', 'observed_at' => now()->toDateString(),
            'review_status' => 'pending',
        ]);

        $this->actingAs($owner)->patch('/settings', $this->preferences([
            'notify_new_submissions' => '1',
            'notify_pending_reviews' => '1',
            'notify_case_escalations' => '0',
        ]))->assertRedirect('/settings');

        $updated = $owner->fresh();
        $this->assertSame([
            'new_submissions' => true,
            'pending_reviews' => true,
            'case_escalations' => false,
        ], $updated->notification_preferences);
        $this->actingAs($updated)->get('/settings')->assertOk()->assertSee('Reviews awaiting action');
        $this->get('/dashboard')->assertOk()->assertSee('Farm reminders')->assertSee('New submissions')
            ->assertSee('Reviews awaiting action')->assertDontSee('Follow-up and referrals');
    }

    public function test_system_administrator_can_save_and_use_administration_reminder_preferences(): void
    {
        $administrator = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create([
            'role' => 'system_administrator',
        ]);
        AuditLog::create([
            'user_id' => $administrator->id,
            'action' => 'admin.user_created',
            'entity_type' => User::class,
            'entity_id' => $administrator->id,
            'timestamp' => now(),
        ]);

        $this->actingAs($administrator)->patch('/settings', $this->preferences([
            'notify_account_activity' => '1',
            'notify_system_changes' => '0',
            'notify_audit_activity' => '0',
        ]))->assertRedirect('/settings');

        $updated = $administrator->fresh();
        $this->assertSame([
            'account_activity' => true,
            'system_changes' => false,
            'audit_activity' => false,
        ], $updated->notification_preferences);
        $this->actingAs($updated)->get('/settings')->assertOk()->assertSee('Administrator reminders')
            ->assertDontSee('Default Farm Area');
        $this->get('/dashboard')->assertOk()->assertSee('System reminders')->assertSee('Account activity')
            ->assertDontSee('System changes')->assertDontSee('Recent audit activity');
    }

    public function test_password_changes_require_the_current_password_and_strong_confirmation(): void
    {
        $user = User::factory()->state(['status' => 'active', 'preferred_language' => 'en', 'text_size' => 'standard'])->create(['password' => 'OriginalPass!123']);
        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'wrong', 'password' => 'NewSecurePass!456',
            'password_confirmation' => 'NewSecurePass!456',
        ])->assertSessionHasErrorsIn('password', ['current_password']);
        $this->assertTrue(Hash::check('OriginalPass!123', $user->fresh()->password));
        $this->put('/settings/password', [
            'current_password' => 'OriginalPass!123', 'password' => 'weak', 'password_confirmation' => 'different',
        ])->assertSessionHasErrorsIn('password', ['password']);
        $this->put('/settings/password', [
            'current_password' => 'OriginalPass!123', 'password' => 'NewSecurePass!456',
            'password_confirmation' => 'NewSecurePass!456',
        ])->assertRedirect('/settings')->assertSessionHas('success');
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
