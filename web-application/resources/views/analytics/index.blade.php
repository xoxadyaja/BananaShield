@extends('layouts.app')
@section('title', 'Farm analytics - BananaShield')
@push('styles')
<style>
    .analytics-filter.analytics-date-filter { gap: 12px; }
    .analytics-date-filter .field { flex: 1 1 9rem; min-width: 0; }
    .analytics-date-filter .analytics-farm-picker { flex-basis: 12rem; }
    .analytics-date-filter [hidden] { display: none; }
    .analytics-date-filter .analytics-scope { flex: 1 1 10rem; text-align: end; }
    .analytics-frequency { margin-top: 18px; }
    .analytics-frequency-tiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
    .analytics-frequency-tile { padding: 14px; border-radius: 12px; background: var(--surface-soft); }
    .analytics-frequency-tile h3 { margin: 0 0 8px; }
    .analytics-frequency-tile p { margin: 6px 0 0; }
    .analytics-quick-periods { display: flex; flex-wrap: wrap; gap: 8px; }
    .analytics-panels .analytics-month { grid-template-columns: minmax(5.5rem, max-content) minmax(0, 1fr) auto; }
    .analytics-status-list > div { display: flex; justify-content: space-between; gap: 8px; border-top: 1px solid var(--line); padding-top: 8px; }
    #reports-by-farm { scroll-margin-top: 6rem; }
    .farm-reports-filter { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: .4rem; margin-inline-start: auto; min-width: 0; }
    .farm-reports-filter label { min-width: 0; max-width: 100%; }
    .farm-reports-filter [hidden] { display: none; }
    .farm-reports-filter .input, .farm-reports-filter .btn { min-height: 2.25rem; padding-block: .3rem; }
    .farm-reports-filter .input { width: auto; max-width: 100%; }
    .farm-reports-custom { display: inline-block; margin-inline: .3em; padding: .15em .5em; border-radius: 1em; background: var(--surface-soft); }
    @media (max-width: 560px) {
        .analytics-frequency-tiles { grid-template-columns: minmax(0, 1fr); }
        .analytics-date-filter .analytics-scope { flex-basis: 100%; text-align: start; }
        .farm-reports-filter { justify-content: flex-start; margin-inline-start: 0; }
    }
</style>
@endpush
@section('content')
@php
    $trendMax = max([1, ...array_column($analytics['trend'], 'total')]);
    $trendTotal = array_sum(array_column($analytics['trend'], 'total'));
    $total = $analytics['summary']['total'];
    $healthyShare = $total ? round(($analytics['summary']['healthy'] / $total) * 100) : 0;
    $diseaseShare = $total ? round(($analytics['summary']['disease'] / $total) * 100) : 0;
    $outcomes = ['healthy' => 'Healthy', 'disease' => 'Disease indication', 'inconclusive' => 'Inconclusive', 'unavailable' => 'Unavailable'];
@endphp

<div class="hero-bar analytics-hero">
    <div class="analytics-hero-copy">
        <h1 class="page-title">{{ __("Farm analytics") }}</h1>
        <p class="page-copy">{{ __("Review healthy screenings, disease indications, and follow-up activity across your recorded farm reports.") }}</p>
    </div>
    <div class="analytics-hero-actions">
        <div class="analytics-hero-signal" aria-label="{{ $healthyShare }} percent of recorded screenings are healthy">
            <span class="analytics-signal-chart" style="--healthy-share: {{ $healthyShare }}%; --disease-share: {{ $diseaseShare }}%"><span>{{ $healthyShare }}%</span></span>
            <span><strong>{{ __("Healthy results") }}</strong><small>{{ __("of all saved screenings") }}</small></span>
        </div>
        @if($canViewReports)<a class="btn btn-secondary" href="{{ route('monitoring', $reportParams) }}">{{ __("View reports") }}</a>@endif
    </div>
</div>

<form class="analytics-filter analytics-date-filter" method="GET" action="{{ route('analytics') }}">
    @foreach($farmReportsOverrides as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <label class="field analytics-farm-picker">
        <span class="field-label">{{ __("Farm") }}</span>
        <select class="input" name="farm">
            <option value="">{{ __("All farms") }}</option>
            @foreach($farms as $farm)
                <option value="{{ $farm->id }}" @selected((string) $farm->id === $selectedFarm)>{{ $farm->farm_name }}</option>
            @endforeach
            <option value="__unassigned" @selected($selectedFarm === '__unassigned')>{{ __("Farm not assigned") }}</option>
        </select>
    </label>
    <label class="field">
        <span class="field-label">{{ __('Period') }}</span>
        <select class="input" id="analytics-period" name="period" data-analytics-period-select>
            @foreach($dateFilter['periods'] as $period => $label)
                <option value="{{ $period }}" @selected($dateFilter['period'] === $period)>{{ __($label) }}</option>
            @endforeach
        </select>
    </label>
    <label class="field" data-analytics-periods="day" @if($dateFilter['period'] !== 'day') hidden @endif>
        <span class="field-label">{{ __('Date') }}</span>
        <input class="input" type="date" name="day" value="{{ $dateFilter['day']->toDateString() }}" @disabled($dateFilter['period'] !== 'day')>
    </label>
    <label class="field" data-analytics-periods="month" @if($dateFilter['period'] !== 'month') hidden @endif>
        <span class="field-label">{{ __('Month') }}</span>
        <select class="input" name="month" @disabled($dateFilter['period'] !== 'month')>
            @foreach($dateFilter['months'] as $month => $label)
                <option value="{{ $month }}" @selected($dateFilter['month'] === $month)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field" data-analytics-periods="month year" @if(!in_array($dateFilter['period'], ['month', 'year'], true)) hidden @endif>
        <span class="field-label">{{ __('Year') }}</span>
        <select class="input" name="year" @disabled(!in_array($dateFilter['period'], ['month', 'year'], true))>
            @foreach($dateFilter['years'] as $year)
                <option value="{{ $year }}" @selected($dateFilter['year'] === $year)>{{ $year }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-primary" type="submit">{{ __("Apply filter") }}</button>
    @if($selectedFarm !== '' || $dateFilter['period'] !== 'all')
        <a class="analytics-reset" href="{{ route('analytics', ['farm' => ''] + $farmReportsOverrides) }}">{{ __('Reset') }}</a>
    @endif
    <p class="analytics-scope"><strong>{{ __($selectedFarmName) }}</strong><span>{{ $dateFilter['label'] }}</span></p>
</form>

<header class="analytics-content-heading">
    <div>
        <h2>{{ __("Farm overview") }}</h2>
        <p>{{ __("A quick read of every saved screening in the selected scope.") }}</p>
    </div>
    <span>{{ number_format($total) }} recorded {{ \Illuminate\Support\Str::plural('screening', $total) }}</span>
</header>
<section class="analytics-summary" aria-label="Recorded screening totals">
    @foreach($analytics['metrics'] as $metric)
        <{{ $canViewReports ? 'a' : 'div' }} class="analytics-summary-item analytics-tone-{{ $metric['tone'] }}" @if($canViewReports) href="{{ $metric['href'] }}" @endif>
            <span>{{ __($metric['label']) }}</span>
            <strong>{{ number_format($metric['value']) }}</strong>
            <small>{{ __($metric['hint']) }}</small>
            @if($canViewReports)<span class="analytics-summary-link">{{ __("View reports") }} <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></span>@endif
        </{{ $canViewReports ? 'a' : 'div' }}>
    @endforeach
</section>
@if($analytics['summary']['unavailable'] > 0)
    <p class="analytics-missing">{{ $analytics['summary']['unavailable'] }} recorded screening(s) have no available result and are included in the total. @if($canViewReports)<a href="{{ route('monitoring', $reportParams + ['outcome' => 'unavailable']) }}">{{ __("View these reports") }}</a>@endif</p>
@endif

@if($total === 0)
    <div class="analytics-empty">
        <h2>{{ __($dateFilter['period'] !== 'all' ? 'No screenings in this period.' : ($selectedFarm !== '' ? 'No screenings recorded for this farm yet' : 'No screenings recorded yet')) }}</h2>
        <p>{{ __("Completed screenings, including healthy results, will appear here once monitoring personnel save them.") }}</p>
    </div>
@endif

<header class="analytics-content-heading analytics-content-heading-insights">
    <div>
        <h2>{{ __("Screening insights") }}</h2>
        <p>{{ __("Compare submission activity with the latest recorded results.") }}</p>
    </div>
</header>
<div class="analytics-panels">
    <section class="analytics-panel" aria-labelledby="submission-activity-title">
        <header class="analytics-panel-heading">
            <div><h2 id="submission-activity-title">{{ __("Submission activity") }}</h2><p>{{ __('By date recorded') }}</p></div>
            <span>{{ number_format($trendTotal) }} reports</span>
        </header>
        <div class="analytics-key">
            @foreach($outcomes as $key => $label)<span><i class="outcome-{{ $key }}" aria-hidden="true"></i>{{ __($label) }}</span>@endforeach
        </div>
        <div class="analytics-months">
            @foreach($analytics['trend'] as $month)
                <div class="analytics-month">
                    <span class="analytics-month-label">{{ $month['label'] }}</span>
                    <div class="analytics-month-track" role="img" aria-label="{{ $month['full_label'] }}: {{ $month['total'] }} reports; {{ $month['healthy'] }} healthy, {{ $month['disease'] }} disease indications, {{ $month['inconclusive'] }} inconclusive, {{ $month['unavailable'] }} unavailable">
                        @foreach($outcomes as $key => $label)
                            @if($month[$key] > 0)<span class="outcome-{{ $key }}" style="width: {{ ($month[$key] / $trendMax) * 100 }}%" title="{{ __($label) }}: {{ $month[$key] }}"></span>@endif
                        @endforeach
                    </div>
                    <strong>{{ $month['total'] }}</strong>
                </div>
            @endforeach
        </div>
        @if($trendTotal === 0)<p class="analytics-panel-note">{{ __('No submissions in this period.') }}</p>@endif
    </section>

    <section class="analytics-panel analytics-results-panel" aria-labelledby="class-distribution-title">
        <header class="analytics-panel-heading"><div><h2 id="class-distribution-title">{{ __("Screening results") }}</h2><p>{{ __('Latest result per report') }} &middot; {{ $dateFilter['label'] }}</p></div></header>
        <div class="analytics-distribution">
            @foreach($analytics['classes'] as $class)
                @if($class['tone'] !== 'unavailable' || $class['value'] > 0)
                    @php $share = $total ? ($class['value'] / $total) * 100 : 0; @endphp
                    <div>
                        <div class="analytics-distribution-label"><span>{{ __($class['label']) }}</span><strong>{{ $class['value'] }} <small>{{ round($share, 1) }}%</small></strong></div>
                        <div class="analytics-distribution-track" aria-hidden="true"><span class="outcome-{{ $class['tone'] }}" style="width: {{ $share }}%"></span></div>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
</div>

@php($frequency = $analytics['diseaseFrequency'])
<section class="analytics-panel analytics-frequency" aria-labelledby="disease-frequency-title">
    <header class="analytics-panel-heading">
        <div><h2 id="disease-frequency-title">{{ __('Disease frequency (Most & least reported)') }}</h2><p>{{ __('Share of disease indications in the selected period') }}</p></div>
        <div class="analytics-quick-periods">
            @foreach(['last_3_months', 'today'] as $quickPeriod)
                @if($dateFilter['period'] !== $quickPeriod)
                    <a class="btn btn-secondary" href="{{ route('analytics', ['farm' => $selectedFarm, 'period' => $quickPeriod] + $farmReportsOverrides) }}">{{ __($dateFilter['periods'][$quickPeriod]) }}</a>
                @endif
            @endforeach
        </div>
    </header>
    <div class="analytics-frequency-tiles">
        @foreach(['most' => 'Most reported disease', 'least' => 'Least reported disease'] as $rank => $title)
            <div class="analytics-frequency-tile">
                <h3>{{ __($title) }}</h3>
                @if($rank === 'most' && !$frequency['total'])
                    <p>{{ __('No disease indications in this period.') }}</p>
                @else
                    @if($frequency[$rank]->count() > 1)<span class="field-help">{{ __('Tie') }}</span>@endif
                    @foreach($frequency[$rank] as $disease)
                        <p><strong>{{ __($disease['label']) }}</strong> &middot; {{ $disease['count'] ? __(':count · :share%', $disease) : __('0 cases') }}</p>
                    @endforeach
                    @if($rank === 'least' && $frequency['least']->first()['count'] === 0 && $frequency['leastReported']->isNotEmpty())
                        <p class="field-help">{{ __('Lowest non-zero count') }}</p>
                        @foreach($frequency['leastReported'] as $disease)
                            <p><strong>{{ __($disease['label']) }}</strong> &middot; {{ __(':count · :share%', $disease) }}</p>
                        @endforeach
                    @endif
                @endif
            </div>
        @endforeach
    </div>
    <div class="analytics-distribution">
        @foreach($frequency['ranked'] as $disease)
            <div>
                <div class="analytics-distribution-label"><span>{{ __($disease['label']) }}</span><strong>{{ $disease['count'] }} <small>{{ $disease['share'] }}%</small></strong></div>
                <div class="analytics-distribution-track" aria-hidden="true"><span class="outcome-disease" style="width: {{ $disease['share'] }}%"></span></div>
            </div>
        @endforeach
    </div>
</section>

<section class="analytics-panel analytics-farms" id="reports-by-farm" aria-labelledby="farm-breakdown-title">
    <header class="analytics-panel-heading">
        <div>
            <h2 id="farm-breakdown-title">{{ __('Reports by farm') }}</h2>
            <p>{{ __("Compare recorded results, then open a farm's reports.") }}</p>
            <p>
                {{ __('Showing: :period', ['period' => $farmReportsPeriodLabel]) }}
                @if($farmReportsHasCustomPeriod)
                    <span class="farm-reports-custom">{{ __('Custom') }}</span>
                    <a href="{{ $farmReportsMatchPageUrl }}">{{ __('Match page') }}</a>
                @endif
            </p>
        </div>
        <form class="farm-reports-filter" method="GET" action="{{ route('analytics') }}#reports-by-farm">
            @foreach($pageFilterInputs as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <label>
                <span class="sr-only">{{ __('Period') }}</span>
                <select class="input" name="farm_reports_period" data-analytics-period-select>
                    @foreach($farmReportsFilter['periods'] as $period => $label)
                        <option value="{{ $period }}" @selected($farmReportsFilter['period'] === $period)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </label>
            <label data-analytics-periods="day" @if($farmReportsFilter['period'] !== 'day') hidden @endif>
                <span class="sr-only">{{ __('Date') }}</span>
                <input class="input" type="date" name="farm_reports_day" value="{{ $farmReportsFilter['day']->toDateString() }}" @disabled($farmReportsFilter['period'] !== 'day')>
            </label>
            <label data-analytics-periods="month" @if($farmReportsFilter['period'] !== 'month') hidden @endif>
                <span class="sr-only">{{ __('Month') }}</span>
                <select class="input" name="farm_reports_month" @disabled($farmReportsFilter['period'] !== 'month')>
                    @foreach($farmReportsFilter['months'] as $month => $label)
                        <option value="{{ $month }}" @selected($farmReportsFilter['month'] === $month)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            @php($showFarmReportsYear = in_array($farmReportsFilter['period'], ['month', 'year'], true))
            <label data-analytics-periods="month year" @unless($showFarmReportsYear) hidden @endunless>
                <span class="sr-only">{{ __('Year') }}</span>
                <select class="input" name="farm_reports_year" @disabled(!$showFarmReportsYear)>
                    @foreach($farmReportsFilter['years'] as $year)
                        <option value="{{ $year }}" @selected($farmReportsFilter['year'] === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn btn-secondary">{{ __('Apply') }}</button>
        </form>
    </header>
    @if($analytics['farmRows']->isEmpty())
        <p class="analytics-panel-note">{{ __("No registered farms yet.") }} @if($canViewReports)<a href="{{ route('farm-settings.index') }}">{{ __("Manage farms") }}</a> {{ __("to register one.") }}@endif</p>
    @else
        @php($showFarmReportsUnavailable = $analytics['farmRows']->sum('unavailable') > 0)
        <div class="analytics-table-wrap" tabindex="0" role="region" aria-label="Screening counts by farm">
            <table class="analytics-farm-table">
                <thead><tr><th scope="col">{{ __("Farm") }}</th><th scope="col">{{ __("Total") }}</th><th scope="col">{{ __("Healthy") }}</th><th scope="col">{{ __("Disease indications") }}</th><th scope="col">{{ __("Inconclusive") }}</th>@if($showFarmReportsUnavailable)<th scope="col">{{ __("Unavailable") }}</th>@endif</tr></thead>
                <tbody>
                    @foreach($analytics['farmRows'] as $farm)
                        <tr>
                            <th scope="row">@if($canViewReports)<a href="{{ $farm['href'] }}">{{ $farm['name'] }}<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>@else{{ $farm['name'] }}@endif<small>{{ $farm['location'] ?: 'Location not provided' }}</small></th>
                            <td><strong>{{ $farm['total'] }}</strong></td><td>{{ $farm['healthy'] }}</td><td>{{ $farm['disease'] }}</td><td>{{ $farm['inconclusive'] }}</td>@if($showFarmReportsUnavailable)<td>{{ $farm['unavailable'] }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="analytics-blocks" aria-labelledby="block-analytics-title">
    <header class="analytics-section-heading">
        <div>
            <h2 id="block-analytics-title">{{ __("Block disease analytics by farm") }}</h2>
            <p>{{ __("Compare the latest disease results for every registered block. Repeated screenings count separately.") }}</p>
        </div>
    </header>
    @forelse($analytics['blockAnalytics'] as $farm)
        <article class="analytics-block-farm" aria-labelledby="block-farm-{{ $farm['id'] }}-title">
            <header class="analytics-panel-heading">
                <div>
                    <h3 id="block-farm-{{ $farm['id'] }}-title">{{ $farm['name'] }}</h3>
                    <p>{{ $farm['location'] ?: 'Location not provided' }}</p>
                </div>
                @if($canViewReports)<a href="{{ route('monitoring', ['farm' => $farm['id']] + $reportParams) }}">{{ __("View farm reports") }}</a>@endif
            </header>

            @if($farm['hotspot']['has_disease'])
                <div class="block-hotspot" role="status">
                    <span class="block-hotspot-label">{{ __("Disease hotspot") }}</span>
                    <div><strong>{{ implode(' and ', $farm['hotspot']['blocks']) }}</strong> {{ count($farm['hotspot']['blocks']) === 1 ? 'has' : 'share' }} the highest disease occurrence: <strong>{{ $farm['hotspot']['count'] }}</strong> {{ \Illuminate\Support\Str::plural('screening', $farm['hotspot']['count']) }}. Leading {{ count($farm['hotspot']['diseases']) === 1 ? 'disease' : 'diseases' }}: <strong>{{ implode(', ', $farm['hotspot']['diseases']) }}</strong>.</div>
                </div>
            @else
                <div class="block-hotspot block-hotspot-empty" role="status"><strong>{{ __("No disease occurrences recorded.") }}</strong><span>{{ __("Healthy, inconclusive, and unavailable results are still shown below.") }}</span></div>
            @endif

            @if($farm['blocks']->isEmpty())
                <div id="{{ $farm['chart_id'] }}" class="block-disease-chart block-disease-chart-empty" role="img" aria-label="No registered blocks or historical block reports for {{ $farm['name'] }} yet.">
                    <p class="analytics-panel-note">{{ __("No registered blocks or historical block reports for this farm yet.") }}</p>
                </div>
            @else
                <div class="block-disease-key" aria-label="Disease chart legend">
                    <span><i class="block-disease-black" aria-hidden="true"></i>Black Sigatoka</span>
                    <span><i class="block-disease-fusarium" aria-hidden="true"></i>Fusarium Wilt</span>
                    <span><i class="block-disease-bbt" aria-hidden="true"></i>Banana Bunchy Top Disease</span>
                </div>
                <div id="{{ $farm['chart_id'] }}" class="block-disease-chart" role="img" aria-label="Disease occurrence by block for {{ $farm['name'] }}. Bars are scaled to {{ $farm['chart_max'] }} disease screenings.">
                    @foreach($farm['blocks'] as $block)
                        <div class="block-disease-row">
                            @if($canViewReports)<a href="{{ $block['href'] }}">{{ $block['name'] }}</a>@else<span>{{ $block['name'] }}</span>@endif
                            <div class="block-disease-track" aria-label="{{ $block['name'] }}: {{ $block['disease'] }} disease {{ \Illuminate\Support\Str::plural('screening', $block['disease']) }}; Black Sigatoka {{ $block['black_sigatoka'] }}, Fusarium Wilt {{ $block['fusarium_wilt'] }}, Banana Bunchy Top Disease {{ $block['banana_bunchy_top_disease'] }}">
                                @foreach(['black_sigatoka' => 'block-disease-black', 'fusarium_wilt' => 'block-disease-fusarium', 'banana_bunchy_top_disease' => 'block-disease-bbt'] as $class => $tone)
                                    @if($block[$class] > 0)<span class="{{ $tone }}" style="width: {{ ($block[$class] / $farm['chart_max']) * 100 }}%" title="{{ str_replace('_', ' ', $class) }}: {{ $block[$class] }}"></span>@endif
                                @endforeach
                            </div>
                            <strong>{{ $block['disease'] }}</strong>
                        </div>
                    @endforeach
                </div>
                <div class="analytics-table-wrap" tabindex="0" role="region" aria-label="Block screening counts for {{ $farm['name'] }}">
                    <table class="analytics-farm-table block-analytics-table">
                        <thead><tr><th scope="col">{{ __("Block") }}</th><th scope="col">{{ __("Total") }}</th><th scope="col">{{ __("Disease") }}</th><th scope="col">Black Sigatoka</th><th scope="col">Fusarium Wilt</th><th scope="col">Banana Bunchy Top</th><th scope="col">{{ __("Healthy") }}</th><th scope="col">{{ __("Inconclusive") }}</th><th scope="col">{{ __("Unavailable") }}</th><th scope="col">{{ __("Dominant disease") }}</th></tr></thead>
                        <tbody>
                            @foreach($farm['blocks'] as $block)
                                <tr>
                                    <th scope="row">@if($canViewReports)<a href="{{ $block['href'] }}">{{ $block['name'] }}<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>@else{{ $block['name'] }}@endif</th>
                                    <td><strong>{{ $block['total'] }}</strong></td><td>{{ $block['disease'] }}</td><td>{{ $block['black_sigatoka'] }}</td><td>{{ $block['fusarium_wilt'] }}</td><td>{{ $block['banana_bunchy_top_disease'] }}</td><td>{{ $block['healthy'] }}</td><td>{{ $block['inconclusive'] }}</td><td>{{ $block['unavailable'] }}</td><td>{{ $block['dominant_disease'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
    @empty
        <div class="analytics-empty"><h2>{{ __("No registered farm selected") }}</h2><p>{{ __("Select a registered farm to review its block disease analytics.") }}</p></div>
    @endforelse
</section>

<section class="analytics-panel analytics-workflow" aria-labelledby="case-status-title">
    <header class="analytics-panel-heading">
        <div><h2 id="case-status-title">{{ __("Case status") }}</h2><p>{{ __("User-recorded follow-up status, separate from the screening result") }}</p></div>
        @if($canViewReports)<a href="{{ route('monitoring', $reportParams + ['review' => 'pending']) }}">{{ $analytics['pendingReview'] }} awaiting owner review</a>@else<span>{{ $analytics['pendingReview'] }} awaiting owner review</span>@endif
    </header>
    <div class="analytics-status-list">
        @foreach($analytics['statuses'] as $status => $count)
            <{{ $canViewReports ? 'a' : 'div' }} @if($canViewReports) href="{{ route('monitoring', $reportParams + ['status' => $status]) }}" @endif><span>{{ __($status) }}</span><strong>{{ $count }}</strong></{{ $canViewReports ? 'a' : 'div' }}>
        @endforeach
    </div>
</section>
<p class="analytics-panel-note analytics-footnote">{{ __("These are saved screening records, not unique plant counts or confirmed diagnoses. Repeated screenings count separately. Healthy results are preliminary; recorded status changes do not establish treatment effectiveness.") }}</p>
@endsection

@push('scripts')
<script>
    for (const period of document.querySelectorAll('[data-analytics-period-select]')) {
        const pickers = period.form.querySelectorAll('[data-analytics-periods]');
        function updatePickers() {
            for (const picker of pickers) {
                const visible = picker.dataset.analyticsPeriods.split(' ').includes(period.value);
                picker.hidden = !visible;
                picker.querySelector('input, select').disabled = !visible;
            }
        }
        period.addEventListener('change', updatePickers);
        updatePickers();
    }
</script>
@endpush
