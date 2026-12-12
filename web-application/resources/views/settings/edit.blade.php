@extends('layouts.app')
@section('title', __('Settings').' - BananaShield')
@section('content')
<div class="hero-bar"><div><h1 class="page-title">{{ __('Settings') }}</h1><p class="page-copy">{{ __('Manage your language, field defaults, and account security.') }}</p></div></div>
<form method="POST" action="{{ route('settings.update') }}" class="form-stack">
    @csrf
    @method('PATCH')
    <section class="card card-pad form-stack">
        <h2>{{ __('Language Preference') }}</h2>
        <label class="field"><span class="field-label">{{ __('Language') }}</span>
            <select class="input" name="preferred_language" required>
                @foreach(['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'] as $code => $label)
                    <option value="{{ $code }}" @selected(old('preferred_language', $user->preferred_language) === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </section>
    <section class="card card-pad form-stack">
        <h2>{{ __('Field Defaults') }}</h2>
        <label class="field"><span class="field-label">{{ __('Default Farm Area') }}</span>
            <select class="input" name="default_farm_profile_id">
                <option value="">{{ __('None / Ask every time') }}</option>
                @foreach($farms as $farm)
                    <option value="{{ $farm->id }}" @selected((string) old('default_farm_profile_id', $user->default_farm_profile_id) === (string) $farm->id)>{{ $farm->farm_name }}</option>
                @endforeach
            </select>
        </label>
    </section>
    <section class="card card-pad form-stack">
        <h2>{{ __('Field Readability') }}</h2>
        <label class="field"><span class="field-label">{{ __('Text size') }}</span>
            <select class="input" name="text_size" required>
                @foreach(['standard' => 'Standard', 'large' => 'Large'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('text_size', $user->text_size) === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        </label>
    </section>
    <section class="card card-pad form-stack">
        <h2>{{ __('Account & Security') }}</h2>
        <label class="field"><span class="field-label">{{ __('Name') }}</span><input class="input" name="name" required maxlength="120" autocomplete="name" value="{{ old('name', $user->name) }}"></label>
        <label class="field"><span class="field-label">{{ __('Email address') }}</span><input class="input" type="email" readonly value="{{ $user->email }}"></label>
        <button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button>
    </section>
</form>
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
        <button class="btn btn-primary" type="submit">{{ __('Change Password') }}</button>
    </form>
</section>
@endsection
