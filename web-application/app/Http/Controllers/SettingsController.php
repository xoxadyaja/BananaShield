<?php

namespace App\Http\Controllers;

use App\Models\FarmProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    private const DEFAULT_NOTIFICATIONS = [
        'monitoring_personnel' => [
            'advisory_updates' => true,
            'review_updates' => true,
            'follow_up_reminders' => true,
        ],
        'farm_owner' => [
            'new_submissions' => true,
            'pending_reviews' => true,
            'case_escalations' => true,
        ],
        'system_administrator' => [
            'account_activity' => true,
            'system_changes' => true,
            'audit_activity' => false,
        ],
    ];

    public function edit(Request $request)
    {
        return view('settings.edit', [
            'user' => $request->user(),
            'farms' => FarmProfile::orderBy('farm_name')->get(),
            'notificationPreferences' => $this->notificationPreferences($request->user()),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'preferred_language' => ['required', 'in:en,tl,ceb'],
            'default_farm_profile_id' => ['nullable', 'integer', 'exists:farm_profiles,id'],
            'text_size' => ['required', 'in:standard,large'],
            'preferred_image_source' => ['nullable', 'in:ask,camera,upload'],
            'notify_advisory_updates' => ['nullable', 'boolean'],
            'notify_review_updates' => ['nullable', 'boolean'],
            'notify_follow_up_reminders' => ['nullable', 'boolean'],
            'notify_new_submissions' => ['nullable', 'boolean'],
            'notify_pending_reviews' => ['nullable', 'boolean'],
            'notify_case_escalations' => ['nullable', 'boolean'],
            'notify_account_activity' => ['nullable', 'boolean'],
            'notify_system_changes' => ['nullable', 'boolean'],
            'notify_audit_activity' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $updates = collect($data)->only([
            'name', 'preferred_language', 'default_farm_profile_id', 'text_size',
        ])->all();

        if ($user->role === 'monitoring_personnel') {
            $updates['preferred_image_source'] = $data['preferred_image_source'] ?? 'ask';
            $updates['notification_preferences'] = [
                'advisory_updates' => (bool) ($data['notify_advisory_updates'] ?? false),
                'review_updates' => (bool) ($data['notify_review_updates'] ?? false),
                'follow_up_reminders' => (bool) ($data['notify_follow_up_reminders'] ?? false),
            ];
        } elseif ($user->role === 'farm_owner') {
            $updates['notification_preferences'] = [
                'new_submissions' => (bool) ($data['notify_new_submissions'] ?? false),
                'pending_reviews' => (bool) ($data['notify_pending_reviews'] ?? false),
                'case_escalations' => (bool) ($data['notify_case_escalations'] ?? false),
            ];
        } elseif ($user->role === 'system_administrator') {
            unset($updates['default_farm_profile_id']);
            $updates['notification_preferences'] = [
                'account_activity' => (bool) ($data['notify_account_activity'] ?? false),
                'system_changes' => (bool) ($data['notify_system_changes'] ?? false),
                'audit_activity' => (bool) ($data['notify_audit_activity'] ?? false),
            ];
        }

        $user->update($updates);
        $request->session()->put('locale', $data['preferred_language']);
        app()->setLocale($data['preferred_language']);

        return redirect()->route('settings.edit')->with('success', __('Settings saved.'))
            ->cookie('bananashield_locale', $data['preferred_language'], 525600);
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();

        return redirect()->route('settings.edit')->with('success', __('Password changed.'));
    }

    public function locale(Request $request)
    {
        $data = $request->validate(['locale' => ['required', 'in:en,tl,ceb']]);
        if ($request->user()) {
            $request->user()->update(['preferred_language' => $data['locale']]);
        }
        $request->session()->put('locale', $data['locale']);

        return back()->cookie('bananashield_locale', $data['locale'], 525600);
    }

    private function notificationPreferences($user): array
    {
        return array_replace(
            self::DEFAULT_NOTIFICATIONS[$user->role] ?? [],
            $user->notification_preferences ?? [],
        );
    }
}
