<?php

namespace App\Http\Controllers;

use App\Models\FarmProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('settings.edit', [
            'user' => $request->user(),
            'farms' => FarmProfile::orderBy('farm_name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'preferred_language' => ['required', 'in:en,tl,ceb'],
            'default_farm_profile_id' => ['nullable', 'integer', 'exists:farm_profiles,id'],
            'text_size' => ['required', 'in:standard,large'],
        ]);
        $request->user()->update($data);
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
}
