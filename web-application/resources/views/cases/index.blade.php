@extends('layouts.app')
@section('title', 'Reports - BananaShield')
@section('content')
@php
    $hasRecordedRange = request()->filled(['recorded_from', 'recorded_to']);
    $isFiltered = $selectedFarm !== '' || $selectedOutcome !== '' || $search !== '' || $selectedBlock !== '' || $selectedStatus !== '' || $selectedReview !== '' || $selectedDecision !== '' || $selectedReportScope !== 'all' || $hasRecordedRange;
    $selectedBlockLabel = $selectedBlock === '__unassigned'
        ? 'Unassigned block'
        : ($blocks->firstWhere('query', $selectedBlock)['name'] ?? $selectedBlock);
    $outcomeLabels = ['healthy' => 'Healthy screenings', 'disease' => 'Disease indications', 'inconclusive' => 'Inconclusive results', 'unavailable' => 'Results unavailable'];
    $selectedFarmName = $selectedFarm === '__unassigned' ? 'Farm not assigned' : $farms->firstWhere('id', $selectedFarm)?->farm_name;
@endphp

<div class="hero-bar monitoring-hero">
    <div>
        <h1 class="page-title">{{ __("Monitor reports by farm block.") }}</h1>
        <p class="page-copy">{{ auth()->user()->role === 'farm_owner' ? __('Filter reports by farm block, personnel, tree codename, diagnosis, case number, or status.') : 'Review shared Monitoring Personnel reports by farm block, submitter, tree codename, case details, or status.' }}</p>
    </div>
    <div class="hero-actions monitoring-hero-actions">
        <div class="report-total" aria-label="{{ number_format($recordTotal) }} {{ auth()->user()->role === 'farm_owner' ? \Illuminate\Support\Str::plural('farm case', $recordTotal) : \Illuminate\Support\Str::plural('available report', $recordTotal) }}">
            <span class="report-total-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg></span>
            <span class="report-total-copy"><small>{{ auth()->user()->role === 'farm_owner' ? 'Farm records' : ($selectedReportScope === 'mine' ? 'Your reports' : 'Available reports') }}</small><span><strong>{{ number_format($recordTotal) }}</strong> {{ auth()->user()->role === 'farm_owner' ? \Illuminate\Support\Str::plural('case', $recordTotal) : \Illuminate\Support\Str::plural('report', $recordTotal) }}</span></span>
        </div>
        @if(auth()->user()->canSubmitScreenings())
            <a class="btn btn-primary new-report-button" href="{{ route('screenings.create') }}">
                <span class="new-report-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 5v14M5 12h14"/></svg></span>
                <span class="new-report-copy"><strong>{{ __("New farm report") }}</strong><small>{{ __("Start a guided screening") }}</small></span>
            </a>
        @endif
    </div>
</div>

<form class="card report-search" method="GET" action="{{ route('monitoring') }}" role="search" aria-label="Search and filter reports">
    @if($hasRecordedRange)
        <input type="hidden" name="recorded_from" value="{{ request('recorded_from') }}">
        <input type="hidden" name="recorded_to" value="{{ request('recorded_to') }}">
    @endif
    @if($selectedReview !== '')<input type="hidden" name="review" value="{{ $selectedReview }}">@endif
    @if($selectedDecision !== '')<input type="hidden" name="decision" value="{{ $selectedDecision }}">@endif
    <div class="report-search-main">
        <label class="report-search-field">
            <span class="report-filter-label">{{ __("Search reports") }}</span>
            <span class="report-search-input-wrap">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                <input type="search" name="q" value="{{ $search }}" maxlength="120" placeholder="{{ __("Case number, plant codename, reporter...") }}" autocomplete="off">
            </span>
        </label>
        <div class="report-search-actions">
            <button class="btn btn-primary" type="submit">{{ __("Search reports") }}<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></button>
            @if($isFiltered)<a class="report-clear-link" href="{{ route('monitoring', ['farm' => '']) }}">{{ __("Clear filters") }}</a>@endif
        </div>
    </div>
    <div class="report-filter-row">
    <label class="report-block-filter report-farm-filter">
        <span class="report-filter-label">{{ __("Farm") }}</span>
        <select name="farm">
            <option value="">{{ __("All farms") }}</option>
            @foreach($farms as $farm)
                <option value="{{ $farm->id }}" @selected((string) $farm->id === $selectedFarm)>{{ $farm->farm_name }}</option>
            @endforeach
            <option value="__unassigned" @selected($selectedFarm === '__unassigned')>{{ __("Farm not assigned") }}</option>
        </select>
    </label>
    <label class="report-block-filter">
        <span class="report-filter-label">{{ __("Block") }}</span>
        <select name="block">
            <option value="">{{ __("All farm blocks") }}</option>
            @foreach($blocks as $block)
                <option value="{{ $block['query'] }}" @selected(\Illuminate\Support\Str::lower($selectedBlock) === \Illuminate\Support\Str::lower($block['query']))>{{ $block['name'] }} ({{ $block['reports_count'] }})</option>
            @endforeach
        </select>
    </label>
    <label class="report-block-filter report-outcome-filter">
        <span class="report-filter-label">{{ __("Result") }}</span>
        <select name="outcome">
            <option value="">{{ __("All results") }}</option>
            @foreach($outcomeLabels as $key => $label)
                <option value="{{ $key }}" @selected($selectedOutcome === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
    </label>
    <label class="report-status-filter">
        <span class="report-filter-label">{{ __("Status") }}</span>
        <select name="status">
            <option value="">{{ __("All statuses") }}</option>
            @foreach(['open', 'improving', 'unchanged', 'worsening', 'referred', 'closed'] as $status)
                <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ __($status) }}</option>
            @endforeach
        </select>
    </label>
    @if(auth()->user()->role === 'monitoring_personnel')
    <label class="report-status-filter">
        <span class="report-filter-label">{{ __("Report visibility") }}</span>
        <select name="report_scope" aria-label="Filter reports by submitter">
            <option value="all" @selected($selectedReportScope === 'all')>{{ __("All Reports") }}</option>
            <option value="mine" @selected($selectedReportScope === 'mine')>{{ __("My Reports") }}</option>
        </select>
    </label>
    @endif
    </div>
    @if($selectedReview !== '' || $selectedDecision !== '')
        <div class="report-active-filters">
            @if($selectedReview !== '')<span>{{ __("Owner review:") }} <strong>{{ __($selectedReview) }}</strong></span>@endif
            @if($selectedDecision !== '')<span>{{ __("Decision:") }} <strong>{{ __($selectedDecision) }}</strong></span>@endif
        </div>
    @endif
</form>

<section class="report-results" aria-labelledby="report-results-heading">
    <div class="report-results-head">
        <div>
            <h2 id="report-results-heading">{{ $outcomeLabels[$selectedOutcome] ?? ($selectedReview === 'pending' ? 'Cases awaiting owner review' : ($selectedDecision === 'inconclusive' ? 'Inconclusive results' : ($selectedDecision === 'conclusive' ? 'Conclusive results' : ($selectedBlock !== '' ? $selectedBlockLabel.' reports' : 'Recorded reports')))) }}</h2>
            @if($selectedFarmName)<p>{{ __("Farm:") }} <strong>{{ __($selectedFarmName ?? '') }}</strong></p>@endif
            <p>{{ number_format($cases->total()) }} {{ \Illuminate\Support\Str::plural('case', $cases->total()) }} {{ $isFiltered ? 'match the current filters' : 'available for review' }}.</p>
        </div>
        @if($selectedBlock !== '')<a href="{{ route('monitoring', array_filter(['farm' => $selectedFarm, 'outcome' => $selectedOutcome, 'q' => $search, 'status' => $selectedStatus, 'review' => $selectedReview, 'decision' => $selectedDecision, 'report_scope' => $selectedReportScope === 'all' ? null : $selectedReportScope])) }}">{{ __("View every block") }}</a>@endif
    </div>

    @if($cases->isEmpty())
        <div class="card empty-state report-empty-state">
            <span class="empty-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 19h16M6 19V9l6-5 6 5v10M9 13h6"/></svg></span>
            @if($recordTotal === 0)
                <h3>{{ __("No farm cases recorded yet") }}</h3>
                <p>{{ __("Complete a guided screening to create the first report and assign it to a farm block.") }}</p>
            @elseif($selectedBlock !== '' && $selectedOutcome === '' && $search === '' && $selectedStatus === '' && $selectedReview === '' && $selectedDecision === '')
                <h3>No reports in {{ __($selectedBlockLabel ?? '') }}</h3>
                <p>{{ __("This block is ready, but no recorded farm case has been assigned to it yet.") }}</p>
            @else
                <h3>{{ __("No reports match these filters") }}</h3>
                <p>{{ __("Try another reporter, block, case number, diagnosis, or status.") }}</p>
                <a class="btn btn-secondary" href="{{ route('monitoring', ['farm' => '']) }}">{{ __("Clear all filters") }}</a>
            @endif
        </div>
    @else
        <div class="report-record-list">
            @foreach($cases as $case)
                <article class="report-list-item" aria-labelledby="report-title-{{ $case->id }}">
                    <span class="report-list-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6"/></svg></span>
                    <div class="report-list-primary">
                        <h3 id="report-title-{{ $case->id }}">{{ $case->latestPrediction?->display_label ?? 'Result unavailable' }}</h3>
                        <p class="report-list-location"><strong>{{ $case->case_number }}</strong><span>Farm: {{ $case->farmProfile?->farm_name ?: 'Not assigned' }}</span><span>{{ $case->farm_section ?: 'Unassigned block' }}</span><span>{{ $case->tree_codename ? 'Tree '.$case->tree_codename : 'Tree codename not provided' }}</span></p>
                        <dl class="report-list-details">
                            <div><dt>{{ __("Observed") }}</dt><dd>{{ $case->observed_at->format('M j, Y') }}</dd></div>
                            <div><dt>{{ __("Submitted by") }}</dt><dd>{{ $case->submitter->name }}@if($case->wasSubmittedBy(auth()->user())) <span class="field-help">{{ __("(You)") }}</span>@endif</dd></div>
                            <div><dt>{{ __("Owner review") }}</dt><dd>{{ __($case->review_status) }}</dd></div>
                            <div><dt>{{ __("Follow-ups") }}</dt><dd>{{ $case->follow_ups_count }}</dd></div>
                        </dl>
                        <p class="report-list-meta"><span>{{ $case->variety ?: __('Variety not provided') }}</span><span>{{ __($case->screening_path) }}</span><span>{{ round(($case->latestPrediction?->confidence ?? 0) * 100) }}% probability</span></p>
                    </div>
                    <div class="report-list-actions">
                        <span class="case-status {{ in_array($case->status, ['worsening', 'referred']) ? 'danger' : (in_array($case->status, ['improving', 'closed']) ? 'success' : 'warning') }}">{{ __($case->status) }}</span>
                        <a class="report-list-open" href="{{ route('cases.show', $case) }}" aria-label="Open case history for {{ $case->case_number }}"><span>{{ __("Open case history") }}</span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>
                        <a class="report-list-advisory" href="{{ route('advisories', ['condition' => $case->latestPrediction?->predicted_class]) }}">{{ __("View advisory") }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $cases->links() }}</div>
    @endif
</section>
@endsection
