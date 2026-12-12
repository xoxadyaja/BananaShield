@extends('layouts.app')
@section('title', 'Sign in - BananaShield')
@push('styles')
<style>
    .login-language { position: relative; }
    .login-language-toggle { width: 44px; justify-content: center; padding: 0; }
    .login-language-toggle[aria-expanded="true"] { background: rgba(255, 255, 255, .12); }
    .login-language-toggle:focus-visible { outline: 2px solid #f1c965; outline-offset: 2px; }
    .login-language-popover {
        position: absolute;
        z-index: 1;
        inset-block-start: calc(100% + 6px);
        inset-inline-end: 0;
        width: min(13rem, calc(100vw - 24px));
        padding: 6px;
        border: 1px solid #d9e5dc;
        border-radius: var(--radius-control);
        background: #fff;
        color: var(--forest-900);
        box-shadow: 0 12px 30px rgba(7, 30, 21, .2);
    }
    .login-language-heading { margin: 0; padding: 4px 10px; color: var(--text-muted); font-size: .8rem; font-weight: 650; }
    .login-language-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        min-height: 44px;
        padding: 6px 10px;
        border: 0;
        border-radius: var(--radius-sm);
        background: transparent;
        color: inherit;
        font: inherit;
        font-size: .95rem;
        text-align: start;
        cursor: pointer;
    }
    .login-language-option[aria-checked="true"] { background: #eaf5ed; font-weight: 650; }
    .login-language-option:hover { background: #f1f7f2; }
    .login-language-option:focus-visible { outline: 2px solid var(--leaf-700); outline-offset: -2px; }
</style>
@endpush

@section('header-actions')
<div class="login-language" id="login-language">
    <button class="nav-link login-language-toggle" id="login-language-toggle" type="button"
        title="{{ __('Language') }}" aria-label="{{ __('Language') }}"
        aria-haspopup="true" aria-expanded="false" aria-controls="login-language-menu">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path d="M10 3h4l.6 2.4 1.6.9 2.4-.7 2 3.4-1.7 1.7v2l1.7 1.7-2 3.4-2.4-.7-1.6.9-.6 2.4h-4L9.4 18l-1.6-.9-2.4.7-2-3.4 1.7-1.7v-2L3.4 9l2-3.4 2.4.7 1.6-.9L10 3z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    </button>
    <form class="login-language-popover" id="login-language-menu" method="POST"
        action="{{ route('locale.update') }}" role="menu" aria-labelledby="login-language-toggle" hidden>
        @csrf
        <p class="login-language-heading" aria-hidden="true">{{ __('Language') }}</p>
        @foreach(['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'] as $code => $label)
            @php($active = app()->getLocale() === $code)
            <button class="login-language-option" type="submit" name="locale" value="{{ $code }}"
                role="menuitemradio" aria-checked="{{ $active ? 'true' : 'false' }}" tabindex="-1">
                <span lang="{{ $code }}">{{ $label }}</span>
                @if($active)
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                @endif
            </button>
        @endforeach
    </form>
</div>
@endsection

@section('content')
<main class="auth-page" id="main-content" tabindex="-1">
    <section class="auth-panel">
        <div class="auth-form">
            <div class="auth-identity"><img src="{{ asset('images/bananashield-logo.svg') }}?v={{ filemtime(public_path('images/bananashield-logo.svg')) }}" alt="" aria-hidden="true"><span>{{ __("Authorized farm workspace") }}</span></div>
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
@push('scripts')
<script>
    (() => {
        const language = document.getElementById('login-language');
        const trigger = document.getElementById('login-language-toggle');
        const menu = document.getElementById('login-language-menu');
        const options = [...menu.querySelectorAll('[role="menuitemradio"]')];

        function openMenu(option) {
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            option.focus();
        }

        function closeMenu() {
            trigger.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
        }

        trigger.addEventListener('click', () => {
            if (menu.hidden) {
                openMenu(menu.querySelector('[aria-checked="true"]') ?? options[0]);
            } else {
                closeMenu();
            }
        });

        language.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault();
                trigger.focus();
                closeMenu();
                return;
            }
            if (event.target === trigger && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                openMenu(event.key === 'ArrowDown' ? options[0] : options[options.length - 1]);
                return;
            }
            const index = options.indexOf(event.target);
            if (index === -1) return;
            const next = {
                ArrowDown: (index + 1) % options.length,
                ArrowUp: (index + options.length - 1) % options.length,
                Home: 0,
                End: options.length - 1,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            options[next].focus();
        });

        document.addEventListener('click', event => {
            if (!language.contains(event.target)) closeMenu();
        });
        document.addEventListener('focusin', event => {
            if (!language.contains(event.target)) closeMenu();
        });
    })();
</script>
@endpush
@push('scripts')<script>const toggle=document.querySelector('.password-toggle'),password=document.getElementById('login-password');toggle?.addEventListener('click',()=>{const showing=password.type==='text';password.type=showing?'password':'text';toggle.setAttribute('aria-label',showing?{{ Illuminate\Support\Js::from(__('Show password')) }}:{{ Illuminate\Support\Js::from(__('Hide password')) }});toggle.setAttribute('aria-pressed',String(!showing));toggle.classList.toggle('active',!showing);});</script>@endpush
