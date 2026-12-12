<?php

namespace App\Http\Controllers;

use App\Models\FarmProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $errors = $request->session()->get('errors', new ViewErrorBag);
        $activeTab = match (true) {
            $errors->password->any() => 'security',
            $errors->profile->any() => 'profile',
            $errors->any() => 'preferences',
            default => $request->query('tab', $request->session()->get('settings_tab', 'profile')),
        };

        return view('settings.edit', [
            'user' => $user,
            'profile' => $user->profile()->first(),
            'farms' => FarmProfile::orderBy('farm_name')->get(),
            'activeTab' => in_array($activeTab, ['profile', 'preferences', 'security'], true) ? $activeTab : 'profile',
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'preferred_language' => ['required', 'in:en,tl,ceb'],
            'default_farm_profile_id' => ['nullable', 'integer', 'exists:farm_profiles,id'],
            'text_size' => ['required', 'in:standard,large'],
        ]);
        $request->user()->update($data);
        $request->session()->put('locale', $data['preferred_language']);
        app()->setLocale($data['preferred_language']);

        return redirect()->route('settings.edit')->with('success', __('Settings saved.'))
            ->with('settings_tab', 'preferences')
            ->cookie('bananashield_locale', $data['preferred_language'], 525600);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'contact_no' => ['bail', 'nullable', 'string', 'max:32', 'regex:/\A\+?[0-9](?:[ -]?[0-9]){6,14}\z/'],
        ], [
            'contact_no.regex' => __('Enter 7 to 15 digits. You can start with + and use spaces or hyphens between digits.'),
        ]);

        $user = $request->user();
        $user->getConnection()->transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name']]);
            $user->profile()->updateOrCreate([], Arr::only($data, ['contact_no']));
        });

        return redirect()->route('settings.edit')->with('success', __('Profile saved.'))
            ->with('settings_tab', 'profile');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();

        return redirect()->route('settings.edit')->with('success', __('Password changed.'))
            ->with('settings_tab', 'security');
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
}
