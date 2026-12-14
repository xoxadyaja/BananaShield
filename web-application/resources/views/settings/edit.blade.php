@extends('layouts.app')
@section('title', __('Settings').' - BananaShield')
@section('content')
<div class="hero-bar"><div><h1 class="page-title">{{ __('Settings') }}</h1><p class="page-copy">{{ $user->role === 'monitoring_personnel' ? __('Set up your field workflow, reminders, and account preferences.') : ($user->role === 'farm_owner' ? __('Set up your farm defaults, review reminders, and account preferences.') : __('Manage your display, administrator reminders, and account security.')) }}</p></div></div>
<form method="POST" action="{{ route('settings.update') }}" class="settings-grid">
    @csrf
    @method('PATCH')
    <div class="form-stack">
        <section class="card card-pad form-stack">
            <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span><div><h2>{{ __('Language Preference') }}</h2><p>{{ __('Choose a language and text size that remain comfortable during field work.') }}</p></div></div>
            <div class="field-grid">
                <label class="field"><span class="field-label">{{ __('Language') }}</span><select class="input" name="preferred_language" required>@foreach(['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'] as $code => $label)<option value="{{ $code }}" @selected(old('preferred_language', $user->preferred_language) === $code)>{{ $label }}</option>@endforeach</select></label>
                <label class="field"><span class="field-label">{{ __('Text size') }}</span><select class="input" name="text_size" required>@foreach(['standard' => 'Standard', 'large' => 'Large'] as $value => $label)<option value="{{ $value }}" @selected(old('text_size', $user->text_size) === $value)>{{ __($label) }}</option>@endforeach</select></label>
            </div>
        </section>

        @if($user->role !== 'system_administrator')
        <section class="card card-pad form-stack">
            <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 20h18M5 20V9l7-5 7 5v11M9 20v-6h6v6"/></svg></span><div><h2>{{ __('Field defaults') }}</h2><p>{{ __('Use the farm you work with most often as the starting point for a new screening.') }}</p></div></div>
            <label class="field"><span class="field-label">{{ __('Default Farm Area') }}</span><select class="input" name="default_farm_profile_id"><option value="">{{ __('None / Ask every time') }}</option>@foreach($farms as $farm)<option value="{{ $farm->id }}" @selected((string) old('default_farm_profile_id', $user->default_farm_profile_id) === (string) $farm->id)>{{ $farm->farm_name }}</option>@endforeach</select></label>
        </section>
        @endif

        @if($user->role === 'monitoring_personnel')
            <section class="card card-pad form-stack">
                <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h4l2-2h4l2 2h4v12H4z"/><circle cx="12" cy="13" r="3"/></svg></span><div><h2>{{ __('Camera & uploads') }}</h2><p>{{ __('Choose the photo source to emphasize when beginning a screening. The image-quality checklist remains visible for every submission.') }}</p></div></div>
                <label class="field"><span class="field-label">{{ __('Preferred photo source') }}</span><select class="input" name="preferred_image_source"><option value="ask" @selected(old('preferred_image_source', $user->preferred_image_source ?? 'ask') === 'ask')>{{ __('Ask every time') }}</option><option value="camera" @selected(old('preferred_image_source', $user->preferred_image_source) === 'camera')>{{ __('Camera') }}</option><option value="upload" @selected(old('preferred_image_source', $user->preferred_image_source) === 'upload')>{{ __('Device files') }}</option></select></label>
            </section>

            <section class="card card-pad form-stack">
                <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><div><h2>{{ __('Dashboard reminders') }}</h2><p>{{ __('Choose which field updates should appear on your dashboard. These do not change the case record or its review status.') }}</p></div></div>
                <div class="preference-grid">
                    <input type="hidden" name="notify_advisory_updates" value="0"><label class="preference-option"><input type="checkbox" name="notify_advisory_updates" value="1" @checked((string) old('notify_advisory_updates', $notificationPreferences['advisory_updates']) === '1')><span><b>{{ __('Advisory updates') }}</b><small>{{ __('Show newly updated active advisories from the last 14 days.') }}</small></span></label>
                    <input type="hidden" name="notify_review_updates" value="0"><label class="preference-option"><input type="checkbox" name="notify_review_updates" value="1" @checked((string) old('notify_review_updates', $notificationPreferences['review_updates']) === '1')><span><b>{{ __('Owner review updates') }}</b><small>{{ __('Show your cases that have been reviewed by a farm owner.') }}</small></span></label>
                    <input type="hidden" name="notify_follow_up_reminders" value="0"><label class="preference-option"><input type="checkbox" name="notify_follow_up_reminders" value="1" @checked((string) old('notify_follow_up_reminders', $notificationPreferences['follow_up_reminders']) === '1')><span><b>{{ __('Follow-up reminders') }}</b><small>{{ __('Show your cases that have been marked as needing follow-up.') }}</small></span></label>
                </div>
            </section>
        @elseif($user->role === 'farm_owner')
            <section class="card card-pad form-stack">
                <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><div><h2>{{ __('Dashboard reminders') }}</h2><p>{{ __('Choose which farm-review updates should appear on your dashboard. Farm notification email remains managed in Manage Farms.') }}</p></div></div>
                <div class="preference-grid">
                    <input type="hidden" name="notify_new_submissions" value="0"><label class="preference-option"><input type="checkbox" name="notify_new_submissions" value="1" @checked((string) old('notify_new_submissions', $notificationPreferences['new_submissions']) === '1')><span><b>{{ __('New submissions') }}</b><small>{{ __('Show cases submitted in the last 7 days that are awaiting review.') }}</small></span></label>
                    <input type="hidden" name="notify_pending_reviews" value="0"><label class="preference-option"><input type="checkbox" name="notify_pending_reviews" value="1" @checked((string) old('notify_pending_reviews', $notificationPreferences['pending_reviews']) === '1')><span><b>{{ __('Reviews awaiting action') }}</b><small>{{ __('Show all recorded cases that still need your review.') }}</small></span></label>
                    <input type="hidden" name="notify_case_escalations" value="0"><label class="preference-option"><input type="checkbox" name="notify_case_escalations" value="1" @checked((string) old('notify_case_escalations', $notificationPreferences['case_escalations']) === '1')><span><b>{{ __('Follow-up and referrals') }}</b><small>{{ __('Show cases marked for continued follow-up or referral.') }}</small></span></label>
                </div>
            </section>
        @elseif($user->role === 'system_administrator')
            <section class="card card-pad form-stack">
                <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><div><h2>{{ __('Administrator reminders') }}</h2><p>{{ __('Choose the recorded administration activity that should appear on your dashboard. System controls remain in Administration.') }}</p></div></div>
                <div class="preference-grid">
                    <input type="hidden" name="notify_account_activity" value="0"><label class="preference-option"><input type="checkbox" name="notify_account_activity" value="1" @checked((string) old('notify_account_activity', $notificationPreferences['account_activity']) === '1')><span><b>{{ __('Account activity') }}</b><small>{{ __('Show user-account changes recorded in the last 7 days.') }}</small></span></label>
                    <input type="hidden" name="notify_system_changes" value="0"><label class="preference-option"><input type="checkbox" name="notify_system_changes" value="1" @checked((string) old('notify_system_changes', $notificationPreferences['system_changes']) === '1')><span><b>{{ __('System changes') }}</b><small>{{ __('Show recorded model, advisory, or supported-category changes from the last 7 days.') }}</small></span></label>
                    <input type="hidden" name="notify_audit_activity" value="0"><label class="preference-option"><input type="checkbox" name="notify_audit_activity" value="1" @checked((string) old('notify_audit_activity', $notificationPreferences['audit_activity']) === '1')><span><b>{{ __('Recent audit activity') }}</b><small>{{ __('Show all activity records created in the last 24 hours.') }}</small></span></label>
                </div>
            </section>
        @endif

        <section class="card card-pad form-stack">
            <div class="settings-card-head"><span class="settings-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg></span><div><h2>{{ __('Account') }}</h2><p>{{ __('Keep your account name current. Your role and email are managed by the system administrator.') }}</p></div></div>
            <label class="field"><span class="field-label">{{ __('Name') }}</span><input class="input" name="name" required maxlength="120" autocomplete="name" value="{{ old('name', $user->name) }}"></label>
            <label class="field"><span class="field-label">{{ __('Email address') }}</span><input class="input" type="email" readonly value="{{ $user->email }}"></label>
            <button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button>
        </section>
    </div>
    <aside class="card card-pad settings-summary" aria-label="{{ __('Current settings summary') }}">
        <h2>{{ __('At a glance') }}</h2>
        <dl class="settings-summary-list">
            <div><dt>{{ __('Language') }}</dt><dd>{{ ['en' => 'English', 'tl' => 'Tagalog', 'ceb' => 'Cebuano / Bisaya'][$user->preferred_language] ?? 'English' }}</dd></div>
            <div><dt>{{ __('Text size') }}</dt><dd>{{ __(ucfirst($user->text_size)) }}</dd></div>
            @if($user->role !== 'system_administrator')<div><dt>{{ __('Default farm') }}</dt><dd>{{ $user->defaultFarmProfile?->farm_name ?? __('Ask every time') }}</dd></div>@endif
            @if($user->role === 'monitoring_personnel')<div><dt>{{ __('Photo source') }}</dt><dd>{{ ['ask' => __('Ask every time'), 'camera' => __('Camera'), 'upload' => __('Device files')][$user->preferred_image_source ?? 'ask'] }}</dd></div>@endif
        </dl>
        <div class="notice"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg><p>{{ __('Farm management, users, disease settings, and model controls remain protected by role.') }}</p></div>
    </aside>
</form>
<section class="card card-pad form-stack settings-session">
    <h2>{{ __('Session') }}</h2>
    <p class="field-help">{{ __('Sign out when you are finished using BananaShield on this device.') }}</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-secondary" type="submit">{{ __('Sign out') }}</button>
    </form>
</section>
<section class="card card-pad form-stack settings-security">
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
