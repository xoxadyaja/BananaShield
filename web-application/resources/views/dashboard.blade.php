@extends('layouts.app')
@section('title', 'Dashboard - BananaShield')
@section('content')
<div class="hero-bar dashboard-hero">
    <div><h1 class="page-title">{{ __('Good day,') }} {{ explode(' ', trim($user->name))[0] }}.</h1><p class="page-copy">{{ $user->role === 'farm_owner' ? __('Review submitted farm cases, follow-up records, advisories, and operational summaries.') : ($user->role === 'monitoring_personnel' ? __('Capture plant images, submit farm cases, and record follow-up observations.') : __('Maintain BananaShield users, supported content, model settings, and activity records.')) }}</p></div>
    @if($user->role === 'monitoring_personnel')<a class="btn btn-primary" href="{{ route('screenings.create') }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 5v14M5 12h14"/></svg>{{ __("Start new screening") }}</a>@elseif($user->role === 'farm_owner')<a class="btn btn-primary" href="{{ route('monitoring') }}">{{ __("Review farm cases") }}</a>@else<a class="btn btn-primary" href="{{ route('admin.index') }}">{{ __("Open administration") }}</a>@endif
</div>

@if($user->isOperational())
@php
    $allCasesUrl = route('monitoring');
    $statusCardUrl = $user->role === 'farm_owner'
        ? route('monitoring', ['review' => 'pending'])
        : ($latestCase ? route('cases.show', $latestCase) : $allCasesUrl);
@endphp
<section class="dashboard-grid" aria-label="Farm activity overview">
    @if($user->role === 'monitoring_personnel')
        <article class="card feature-card"><span class="feature-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 20c8 0 15-5 16-16-8 1-15 8-16 16Z"/></svg></span><h2>{{ __("Guided visual screening") }}</h2><p>{{ __("Choose Leaf or Whole-Plant capture guidance. Images from both paths are processed by the same four-class model.") }}</p><a class="btn btn-gold" href="{{ route('screenings.create') }}">{{ __("Begin screening") }} <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a></article>
    @else
        <article class="card feature-card"><span class="feature-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg></span><h2>{{ __("Case review and monitoring") }}</h2><p>{{ __("Review reports submitted by Monitoring Personnel, follow-up histories, preliminary outputs, and cases needing attention.") }}</p><a class="btn btn-gold" href="{{ route('monitoring') }}">{{ __("Review recorded cases") }} <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a></article>
    @endif
    <a class="card stat-card stat-card-link" href="{{ $allCasesUrl }}" aria-label="{{ $user->role === 'farm_owner' ? 'Open all '.number_format($caseCount).' recorded farm cases' : 'Open '.number_format($caseCount).' available reports' }}"><span class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 3h14v18H5zM8 7h8M8 11h8"/></svg></span><span class="stat-value">{{ number_format($caseCount) }}</span><span class="stat-label">{{ $user->role === 'farm_owner' ? __('Farm cases recorded') : __('Available reports') }}</span><span class="stat-card-action" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 12h14M14 7l5 5-5 5"/></svg></span></a>
    <a class="card stat-card stat-card-link" href="{{ $statusCardUrl }}" aria-label="{{ $user->role === 'farm_owner' ? 'Open '.number_format($pendingReviewCount).' cases awaiting owner review' : ($latestCase ? 'Open your latest case with status '.__($latestCase->status) : 'Open your submitted reports') }}"><span class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 4v16h16M7 15l4-4 3 2 5-6"/></svg></span><span class="stat-value">{{ $user->role === 'farm_owner' ? number_format($pendingReviewCount) : ($latestCase?->status ? __($latestCase->status) : '-') }}</span><span class="stat-label">{{ $user->role === 'farm_owner' ? __('Cases awaiting owner review') : __('Latest case status') }}</span><span class="stat-card-action" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M5 12h14M14 7l5 5-5 5"/></svg></span></a>
</section>

@if($fieldReminders->isNotEmpty())
    <section class="card card-pad field-reminders" aria-labelledby="field-reminders-title">
        <div class="section-head"><div><h2 id="field-reminders-title">{{ $user->role === 'farm_owner' ? __('Farm reminders') : __('Field reminders') }}</h2><p class="field-help">{{ __('Based on the update types enabled in your settings.') }}</p></div><a href="{{ route('settings.edit') }}">{{ __('Manage reminders') }}</a></div>
        <div class="field-reminder-list">
            @foreach($fieldReminders as $reminder)
                <a href="{{ $reminder['url'] }}" class="field-reminder"><span><strong>{{ $reminder['count'] }}</strong><b>{{ __($reminder['title']) }}</b><small>{{ $reminder['detail'] }}</small></span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a>
            @endforeach
        </div>
    </section>
@endif

@if($user->role === 'farm_owner')
    <section class="card farm-profile-strip">
    <span class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 20h18M5 20V9l7-5 7 5v11M9 20v-6h6v6"/></svg></span>
    <div><h2>{{ $farmProfile?->farm_name ?? __('Add your first farm') }}</h2><p>{{ $farmProfile ? collect([$farmProfile->municipality, $farmProfile->province])->filter()->implode(', ') : __('Create a farm record to keep its details organized.') }}</p></div>
    <a class="btn btn-secondary" href="{{ route('farm-settings.index') }}">{{ __("Manage farms") }}</a>
</section>
@endif

<div class="section-head"><h2>{{ __("Recent farm records") }}</h2><a href="{{ route('monitoring') }}">{{ __("View all cases") }}</a></div>
@if($recentCases->isEmpty())
    <section class="card empty-state"><span class="empty-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16v14H4zM8 9h8"/></svg></span><h3>{{ __("No cases recorded yet") }}</h3><p>{{ $user->role === 'farm_owner' ? __('Cases submitted by Monitoring Personnel will appear here for review.') : __('A completed screening will be saved as a farm case and appear here.') }}</p>@if($user->role === 'monitoring_personnel')<a class="btn btn-secondary" style="margin-top:18px" href="{{ route('screenings.sample') }}">{{ __("View sample result") }}</a>@endif</section>
@else
    <section class="card data-table-wrap"><table class="data-table"><thead><tr><th>{{ __("Case") }}</th><th>{{ __("Observed") }}</th><th>{{ __("Preliminary result") }}</th><th>{{ __("Status") }}</th><th>{{ __("Review") }}</th></tr></thead><tbody>@foreach($recentCases as $case)<tr><td><a href="{{ route('cases.show',$case) }}">{{ $case->case_number }}</a></td><td>{{ $case->observed_at->format('M j, Y') }}</td><td>{{ $case->latestPrediction?->display_label ?? __('Unavailable') }}</td><td>{{ __($case->status) }}</td><td>{{ __($case->review_status) }}</td></tr>@endforeach</tbody></table></section>
@endif
@else
<section class="card card-pad"><span class="status-pill">{{ __("System Administrator") }}</span><h2 class="admin-lead">{{ __("Administration and maintenance") }}</h2><p class="page-copy">{{ __("Manage authorized users, active disease categories, versioned advisory content, the single active model registry entry, confidence thresholds, and audit logs. Historical screening results are preserved when settings change.") }}</p><a class="btn btn-secondary" href="{{ route('admin.index') }}">{{ __("Manage system records") }}</a></section>
@if($fieldReminders->isNotEmpty())
    <section class="card card-pad field-reminders" aria-labelledby="system-reminders-title">
        <div class="section-head"><div><h2 id="system-reminders-title">{{ __('System reminders') }}</h2><p class="field-help">{{ __('Based on the activity types enabled in your settings.') }}</p></div><a href="{{ route('settings.edit') }}">{{ __('Manage reminders') }}</a></div>
        <div class="field-reminder-list">
            @foreach($fieldReminders as $reminder)
                <a href="{{ $reminder['url'] }}" class="field-reminder"><span><strong>{{ $reminder['count'] }}</strong><b>{{ __($reminder['title']) }}</b><small>{{ $reminder['detail'] }}</small></span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a>
            @endforeach
        </div>
    </section>
@endif
@endif
@endsection
