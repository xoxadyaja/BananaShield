<!doctype html>
<html lang="{{ app()->getLocale() }}" class="{{ auth()->user()?->text_size === 'large' ? 'text-size-large' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173d2c">
    <meta name="description" content="BananaShield preliminary disease screening, farm reporting, monitoring, and advisory support.">
    <title>@yield('title', 'BananaShield')</title>
    <link rel="icon" href="{{ asset('images/bananashield-logo.svg') }}?v={{ filemtime(public_path('images/bananashield-logo.svg')) }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/bananashield.css') }}?v={{ filemtime(public_path('css/bananashield.css')) }}">
    <style>
        html.text-size-large { font-size: 112.5%; }
        html.text-size-large body { font-size: 1.125rem; }
        html.text-size-large .input, html.text-size-large .btn,
        html.text-size-large .data-table, html.text-size-large .field-label,
        html.text-size-large .sidebar-nav a { font-size: 1rem; }
        a.avatar { display: grid; text-decoration: none; }
        a.sidebar-user { color: inherit; text-decoration: none; border-radius: var(--radius-md); }
        a.sidebar-user:hover { background-color: rgba(47, 118, 80, .08); }
        a.avatar:hover { box-shadow: 0 0 0 2px rgba(244, 201, 101, .4); }
    </style>
    @stack('styles')
</head>
<body class="{{ request()->routeIs('login') ? 'auth-route' : 'app-route' }} {{ request()->routeIs('dashboard') ? 'dashboard-route' : '' }} {{ auth()->check() ? 'role-'.auth()->user()->role : '' }}">
<!--
THESIS: BananaShield is a calm field-operations console: evidence is easy to scan, actions are unmistakable, and uncertainty remains visible.
OWN-WORLD: Deep leaf-green navigation, warm field-paper surfaces, muted soil details, disciplined 12px corners, and high-legibility operational type.
STORY: Personnel capture evidence, owners review the durable case record, and administrators maintain the system without confusing a screen with a diagnosis.
FIRST VIEWPORT: A stable header and role-aware navigation frame a clear page title, essential task context, and one primary action at the reading edge.
FORM: Restrained agricultural operations system; seed ac093719.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance.
-->
<a class="skip-link" href="#main-content">{{ __("Skip to main content") }}</a>
<div class="shell">
    <header class="app-header">
        <nav class="container nav" aria-label="Primary navigation">
            <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                <span class="brand-mark"><img src="{{ asset('images/bananashield-logo.svg') }}?v={{ filemtime(public_path('images/bananashield-logo.svg')) }}" alt="BananaShield banana and shield emblem"></span>
                <span><span class="brand-name">BananaShield</span><span class="brand-sub">{{ __("DISEASE SCREENING & FARM MONITORING") }}</span></span>
            </a>
            <div class="nav-actions">
                @auth
                    <a class="avatar" href="{{ route('settings.edit', ['tab' => 'profile']) }}" title="{{ __('My Profile') }}" aria-label="{{ __('My Profile') }}">{{ str(auth()->user()->name)->substr(0, 2)->upper() }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-link" type="submit" aria-label="{{ __('Log Out') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg></button></form>
                @endauth
                @yield('header-actions')
            </div>
        </nav>
    </header>

    @if(request()->routeIs('login'))
        @yield('content')
    @else
        <div class="container app-frame">
        @auth
            @php
                $operational = auth()->user()->isOperational();
            @endphp
            <aside class="sidebar" aria-label="Workspace navigation">
                <a class="sidebar-user" href="{{ route('settings.edit', ['tab' => 'profile']) }}"><span class="sidebar-avatar" aria-hidden="true">{{ str(auth()->user()->name)->substr(0, 2)->upper() }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ __(auth()->user()->role) }}</small></div></a>
                <p class="sidebar-label">{{ __("Workspace") }}</p>
                <nav class="sidebar-nav">
                    <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 11 12 4l9 7v9H3z"/><path d="M9 20v-6h6v6"/></svg><span>{{ __("Dashboard") }}</span></a>
                    @if($operational)
                        @if(auth()->user()->canSubmitScreenings())<a class="{{ request()->routeIs('screenings.*') ? 'active' : '' }}" href="{{ route('screenings.create') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg><span>{{ __("AI Screening") }}</span></a>@endif
                        <a class="{{ request()->routeIs('monitoring','cases.*') ? 'active' : '' }}" href="{{ route('monitoring') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg><span>{{ __("Reports") }}</span></a>
                    @endif
                    @if(auth()->user()->role === 'farm_owner')
                        <a class="{{ request()->routeIs('analytics') ? 'active' : '' }}" href="{{ route('analytics') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg><span>{{ __("Analytics") }}</span></a>
                        <a class="{{ request()->routeIs('farm-settings.*') ? 'active' : '' }}" href="{{ route('farm-settings.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h16M7 3v8M4 17h16M16 13v8"/></svg><span>{{ __("Manage Farms") }}</span></a>
                        <a class="{{ request()->routeIs('accounts.*') ? 'active' : '' }}" href="{{ route('accounts.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-4 2-7 6-7s6 3 6 7M18 8v6M15 11h6"/></svg><span>{{ __("Manage Accounts") }}</span></a>
                    @endif
                </nav>
                <p class="sidebar-label">{{ __("Advisory support") }}</p>
                <nav class="sidebar-nav"><a class="{{ request()->routeIs('advisories') ? 'active' : '' }}" href="{{ route('advisories') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 4h11a3 3 0 0 1 3 3v13H7a2 2 0 0 1-2-2z"/><path d="M8 8h7M8 12h6"/></svg><span>{{ __("Advisory Library") }}</span></a></nav>
                <p class="sidebar-label" id="account-navigation">{{ __('Account') }}</p>
                <nav class="sidebar-nav" aria-labelledby="account-navigation">
                    <a href="{{ route('settings.edit') }}" @class(['active' => request()->routeIs('settings.*')]) @if(request()->routeIs('settings.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path d="M10 3h4l.6 2.4 1.6.9 2.4-.7 2 3.4-1.7 1.7v2l1.7 1.7-2 3.4-2.4-.7-1.6.9-.6 2.4h-4L9.4 18l-1.6-.9-2.4.7-2-3.4 1.7-1.7v-2L3.4 9l2-3.4 2.4.7 1.6-.9L10 3z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <span>{{ __('Settings') }}</span>
                    </a>
                    @if(auth()->user()->role === 'system_administrator')
                        <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3 4 7v5c0 5 3 8 8 10 5-2 8-5 8-10V7z"/><path d="M9 12h6M12 9v6"/></svg><span>{{ __("Administration") }}</span></a>
                    @endif
                </nav>
                <div class="sidebar-help"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg><div><strong>{{ __("Preliminary screening only") }}</strong><small>{{ __("Results do not replace agricultural assessment or laboratory confirmation.") }}</small></div></div>
            </aside>
        @endauth
        <main class="main app-content {{ request()->routeIs('dashboard') ? 'dashboard-module' : '' }}" id="main-content" tabindex="-1">
            @if(session('success'))<div class="alert alert-success"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m5 12 4 4L19 6"/></svg><span>{{ session('success') }}</span></div>@endif
            @if($errors->any())<div class="alert alert-error"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg><span>{{ $errors->first() }}</span></div>@endif
            @yield('content')
        </main></div>
    @endif

    @auth
        @php
            $mobileNavClass = auth()->user()->role === 'farm_owner' ? 'five' : (auth()->user()->isOperational() ? 'four' : 'three');
        @endphp
        <nav class="mobile-nav mobile-nav-{{ $mobileNavClass }}" aria-label="Mobile navigation">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 11 12 4l9 7v9H3z"/></svg>{{ __("Home") }}</a>
            @if(auth()->user()->isOperational())
                @if(auth()->user()->canSubmitScreenings())<a class="{{ request()->routeIs('screenings.*') ? 'active' : '' }}" href="{{ route('screenings.create') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>{{ __("Screen") }}</a>@endif
                <a class="{{ request()->routeIs('monitoring','cases.*') ? 'active' : '' }}" href="{{ route('monitoring') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16v14H4z"/></svg>{{ __("Cases") }}</a>
                @if(auth()->user()->role === 'farm_owner')
                    <a class="{{ request()->routeIs('analytics') ? 'active' : '' }}" href="{{ route('analytics') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 20V10M10 20V4M16 20v-7"/></svg>{{ __("Analytics") }}</a>
                    <a class="{{ request()->routeIs('farm-settings.*') ? 'active' : '' }}" href="{{ route('farm-settings.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h16M7 3v8M4 17h16M16 13v8"/></svg>{{ __("Farms") }}</a>
                    <a class="{{ request()->routeIs('accounts.*') ? 'active' : '' }}" href="{{ route('accounts.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-4 2-7 6-7s6 3 6 7M18 8v6M15 11h6"/></svg>{{ __("Accounts") }}</a>
                @else<a href="{{ route('advisories') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 4h14v16H5z"/></svg>{{ __("Advisories") }}</a>@endif
            @else
                <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3 4 7v5c0 5 3 8 8 10 5-2 8-5 8-10V7z"/></svg>{{ __("Admin") }}</a>
                <a class="{{ request()->routeIs('advisories') ? 'active' : '' }}" href="{{ route('advisories') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 4h14v16H5z"/></svg>{{ __("Advisories") }}</a>
            @endif
        </nav>
    @endauth
</div>
@stack('scripts')
</body>
</html>
