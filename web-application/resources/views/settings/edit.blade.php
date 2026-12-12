@extends('layouts.app')
@section('title', __('Settings').' - BananaShield')
@push('styles')
<style>
    .app-content > .settings-heading.hero-bar { margin-bottom: 16px; padding-block: clamp(16px, 3vw, 28px); }
    .settings-tablist { display: flex; gap: 6px; margin-bottom: 14px; overflow-x: auto; padding: 4px; }
    .settings-tablist [role="tab"] { white-space: nowrap; min-width: 0; padding-inline: clamp(7px, 1.6vw, 17px); }
    .settings-tablist [role="tab"][aria-selected="true"] { background: var(--forest-900); color: #fff; }
    .settings-tablist [role="tab"]:focus-visible { outline: 2px solid var(--leaf-700); outline-offset: 2px; }
    .settings-tabs [hidden] { display: none; }
    .settings-tabs .form-stack { gap: 12px; }
    .settings-tabs .card-pad { padding: clamp(14px, 2vw, 22px); }
    .settings-tabs :is(h2, h3, p) { margin: 0; }
    .settings-preferences, .settings-security { display: grid; gap: 14px; }
    .settings-preferences > *, .settings-security > * { min-width: 0; }
    .settings-security { align-items: start; }
    @media (min-width: 900px) {
        .settings-preferences { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (min-width: 761px) {
        .settings-security { grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr); }
    }
</style>
@endpush
@section('content')
<div class="hero-bar settings-heading"><div><h1 class="page-title" id="settings-title">{{ __('Settings') }}</h1><p class="page-copy">{{ __('Manage your profile, preferences, and account security.') }}</p></div></div>
<div class="settings-tabs" id="settings-tabs">
    <div class="settings-tablist" role="tablist" aria-labelledby="settings-title">
        @foreach(['profile' => 'Profile', 'preferences' => 'Preferences', 'security' => 'Security & Session'] as $tab => $label)
            <a class="btn btn-secondary" role="tab" id="settings-tab-{{ $tab }}"
                href="{{ route('settings.edit', ['tab' => $tab]) }}"
                aria-controls="settings-panel-{{ $tab }}"
                aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === $tab ? '0' : '-1' }}">{{ __($label) }}</a>
        @endforeach
    </div>
    <section class="card card-pad form-stack" id="settings-panel-profile" role="tabpanel" aria-labelledby="settings-tab-profile" @if($activeTab !== 'profile') hidden @endif>
        <h2 id="profile-heading">{{ __('My Profile') }}</h2>
        <form method="POST" action="{{ route('settings.profile') }}" class="form-stack">
            @csrf
            @method('PATCH')
            @php
                $profileName = $errors->profile->any() ? old('name', $user->name) : $user->name;
                $contactNo = old('contact_no', $profile?->contact_no);
            @endphp
            <div class="field-grid">
                <div class="field">
                    <label class="field-label" for="profile-name">{{ __('Name') }}</label>
                    <input class="input" id="profile-name" name="name" required maxlength="120" autocomplete="name"
                        value="{{ is_string($profileName) ? $profileName : '' }}"
                        @error('name', 'profile') aria-invalid="true" aria-describedby="profile-name-error" @enderror>
                    @error('name', 'profile')
                        <span id="profile-name-error" class="alert alert-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="profile-phone">{{ __('Phone number') }}</label>
                    <input class="input" id="profile-phone" name="contact_no" type="tel" maxlength="32" autocomplete="tel"
                        value="{{ is_string($contactNo) ? $contactNo : '' }}"
                        aria-describedby="profile-phone-help{{ $errors->profile->has('contact_no') ? ' profile-phone-error' : '' }}"
                        @error('contact_no', 'profile') aria-invalid="true" @enderror>
                    <span id="profile-phone-help" class="field-help">{{ __('Optional. Use 7 to 15 digits, with spaces or hyphens if needed.') }}</span>
                    @error('contact_no', 'profile')
                        <span id="profile-phone-error" class="alert alert-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <label class="field">
                    <span class="field-label">{{ __('Email address') }}</span>
                    <input class="input" type="email" readonly value="{{ $user->email }}">
                </label>
                <label class="field">
                    <span class="field-label">{{ __('Assigned role') }}</span>
                    <input class="input" readonly value="{{ __($user->role) }}">
                </label>
            </div>
            <div><button class="btn btn-primary" type="submit">{{ __('Save profile') }}</button></div>
        </form>
    </section>
    <section class="card card-pad form-stack" id="settings-panel-preferences" role="tabpanel" aria-labelledby="settings-tab-preferences" @if($activeTab !== 'preferences') hidden @endif>
        <h2>{{ __('Language and field preferences') }}</h2>
        <form method="POST" action="{{ route('settings.update') }}" class="form-stack">
            @csrf
            @method('PATCH')
            <div class="settings-preferences">
                <div class="form-stack">
                    <h3>{{ __('Language Preference') }}</h3>
                    <label class="field"><span class="field-label">{{ __('Language') }}</span>
                        <select class="input" name="preferred_language" required>
                            @foreach(['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('preferred_language', $user->preferred_language) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="form-stack">
                    <h3>{{ __('Field Defaults') }}</h3>
                    <label class="field"><span class="field-label">{{ __('Default Farm Area') }}</span>
                        <select class="input" name="default_farm_profile_id">
                            <option value="">{{ __('None / Ask every time') }}</option>
                            @foreach($farms as $farm)
                                <option value="{{ $farm->id }}" @selected(in_array(old('default_farm_profile_id', $user->default_farm_profile_id), [$farm->id, (string) $farm->id], true))>{{ $farm->farm_name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="form-stack">
                    <h3>{{ __('Field Readability') }}</h3>
                    <label class="field"><span class="field-label">{{ __('Text size') }}</span>
                        <select class="input" name="text_size" required>
                            @foreach(['standard' => 'Standard', 'large' => 'Large'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('text_size', $user->text_size) === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>
            <div><button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button></div>
        </form>
    </section>
    <div class="settings-security" id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" @if($activeTab !== 'security') hidden @endif>
        <section class="card card-pad form-stack" aria-labelledby="session-heading">
            <h2 id="session-heading">{{ __('Session') }}</h2>
            <p>{{ __('Log out to end your current session on this device.') }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-secondary" type="submit">{{ __('Log Out') }}</button>
            </form>
        </section>
        <section class="card card-pad form-stack">
            <h2>{{ __('Change Password') }}</h2>
            @if($errors->password->any())<div class="alert alert-error" role="alert"><ul>@foreach($errors->password->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ route('settings.password') }}" class="form-stack">
                @csrf
                @method('PUT')
                <label class="field"><span class="field-label">{{ __('Current password') }}</span><input class="input" name="current_password" type="password" autocomplete="current-password" required></label>
                <label class="field"><span class="field-label">{{ __('New password') }}</span><input class="input" name="password" type="password" autocomplete="new-password" minlength="12" required></label>
                <p class="field-help">{{ __('Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.') }}</p>
                <label class="field"><span class="field-label">{{ __('Confirm new password') }}</span><input class="input" name="password_confirmation" type="password" autocomplete="new-password" required></label>
                <div><button class="btn btn-primary" type="submit">{{ __('Change Password') }}</button></div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const tabs = [...document.querySelectorAll('#settings-tabs [role="tab"]')];

        function selectTab(selectedTab) {
            for (const tab of tabs) {
                const selected = tab === selectedTab;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
                document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
            }
            const url = new URL(window.location.href);
            url.searchParams.set('tab', new URL(selectedTab.href).searchParams.get('tab'));
            window.history.replaceState(window.history.state, '', url);
        }

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                selectTab(tab);
            });
            tab.addEventListener('keydown', event => {
                const target = {
                    ArrowLeft: tabs[(index + tabs.length - 1) % tabs.length],
                    ArrowRight: tabs[(index + 1) % tabs.length],
                    Home: tabs[0],
                    End: tabs[tabs.length - 1],
                    ' ': tab,
                }[event.key];
                if (!target) return;
                event.preventDefault();
                selectTab(target);
                target.focus();
            });
        });

        const selected = tabs.find(tab => tab.getAttribute('aria-selected') === 'true');
        if (selected !== tabs[0] || new URLSearchParams(window.location.search).has('tab')) {
            selectTab(selected);
        }
    })();
</script>
@endpush
