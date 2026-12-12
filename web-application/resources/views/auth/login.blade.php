@extends('layouts.app')
@section('title', 'Sign in - BananaShield')
@section('content')
<main class="auth-page" id="main-content" tabindex="-1">
    <section class="auth-panel">
        <div class="auth-form">
            <div class="auth-identity"><img src="{{ asset('images/bananashield-logo.svg') }}?v={{ filemtime(public_path('images/bananashield-logo.svg')) }}" alt="" aria-hidden="true"><span>{{ __("Authorized farm workspace") }}</span></div>
            <form method="POST" action="{{ route('locale.update') }}" class="form-stack">
                @csrf
                <label class="field"><span class="field-label">{{ __('Language') }}</span>
                    <select name="locale" class="input">
                        @foreach(['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'] as $code => $label)
                            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-secondary">{{ __('Apply language') }}</button>
            </form>
            <p class="eyebrow">{{ __("Welcome back") }}</p>
            <h1 class="auth-title">{{ __("Sign in to BananaShield") }}</h1>
            <p class="auth-copy">{{ __("Access screening, farm reports, monitoring, advisory information, or system administration according to your assigned role.") }}</p>
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <form class="form-stack" method="POST" action="{{ route('login.attempt') }}">@csrf
                <label class="field"><span class="field-label">{{ __("Email address") }}</span><span class="input-wrap"><svg class="input-icon icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><input class="input" required type="email" name="email" value="{{ old('email') }}" placeholder="name@bananashield.local" autocomplete="email" autofocus></span></label>
                <label class="field"><span class="field-label">{{ __("Password") }}</span><span class="input-wrap password-wrap"><svg class="input-icon icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><input id="login-password" class="input" required type="password" name="password" placeholder="{{ __('Enter your password') }}" autocomplete="current-password"><button class="password-toggle" type="button" aria-label="{{ __('Show password') }}" aria-controls="login-password" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></span></label>
                <label class="checkbox"><input type="checkbox" name="remember"><span>{{ __("Keep me signed in on this trusted device") }}</span></label>
                <button class="btn btn-primary btn-block" type="submit">{{ __("Sign in securely") }} <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 12h14M14 7l5 5-5 5"/></svg></button>
            </form>
            <p class="auth-footer">{{ __("Accounts are issued and managed by the BananaShield System Administrator.") }}</p>
        </div>
    </section>
    <aside class="auth-aside"><div class="auth-story"><span class="pill"><img src="{{ asset('images/bananashield-logo.svg') }}?v={{ filemtime(public_path('images/bananashield-logo.svg')) }}" alt="" aria-hidden="true"> {{ __("Built for farm-level decision support") }}</span><h2>{{ __("Screen visibly.") }}<br>{{ __("Report clearly.") }}<br>{{ __("Monitor responsibly.") }}</h2><p>{{ __("One centralized workspace for preliminary image classification, farm reporting, follow-ups, advisory support, and operational analytics.") }}</p><div class="trust-row"><div class="trust-item"><b>{{ __("1 model") }}</b><span>{{ __("Both guided capture paths") }}</span></div><div class="trust-item"><b>{{ __("4 classes") }}</b><span>{{ __("Supported plant conditions") }}</span></div><div class="trust-item"><b>{{ __("Private") }}</b><span>{{ __("Protected case images") }}</span></div></div></div></aside>
</main>
@endsection
@push('scripts')<script>const toggle=document.querySelector('.password-toggle'),password=document.getElementById('login-password');toggle?.addEventListener('click',()=>{const showing=password.type==='text';password.type=showing?'password':'text';toggle.setAttribute('aria-label',showing?{{ Illuminate\Support\Js::from(__('Show password')) }}:{{ Illuminate\Support\Js::from(__('Hide password')) }});toggle.setAttribute('aria-pressed',String(!showing));toggle.classList.toggle('active',!showing);});</script>@endpush
