@extends('layouts.app')
@section('title', $case->case_number.' - BananaShield')
@push('styles')
<style>
    .case-detail-side { display: flex; flex-direction: column; gap: 12px; }
    .case-detail-side > .notice { flex: none; }
    .case-review-card { max-height: none; overflow-y: visible; }
    .case-review-card .form-stack { gap: 14px; }
    .owner-recommendation { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-subtle); }
    .owner-recommendation > h3, .owner-recommendation > p { margin: 0; }
    .owner-recommendation-text { white-space: pre-line; overflow-wrap: anywhere; }
    .owner-recommendation textarea { min-height: 6rem; resize: vertical; }

    @media (width > 1000px) {
        .case-detail-side {
            --case-review-top: calc(73px + 1rem);
            position: sticky;
            top: var(--case-review-top);
            align-self: start;
            max-height: calc(100vh - var(--case-review-top) - 1rem);
            max-height: calc(100dvh - var(--case-review-top) - 1rem);
        }
        .case-review-card {
            min-height: 0;
            max-height: inherit;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
        }
        .case-review-card::-webkit-scrollbar { width: 6px; }
        .case-review-card::-webkit-scrollbar-thumb { background: #839e8d; border-radius: 6px; }
        @supports (scrollbar-width: thin) {
            .case-review-card {
                scrollbar-width: thin;
                scrollbar-color: #839e8d transparent;
            }
        }
    }
</style>
@endpush
@section('content')
@php
    $isSubmitter = $case->wasSubmittedBy(auth()->user());
    $canAddFollowUp = auth()->user()->role === 'monitoring_personnel' && $case->status !== 'closed';
    $prediction = $case->latestPrediction;
    $screeningImage = $case->images->firstWhere('image_type', 'original') ?? $case->images->first();
    $detectedView = $screeningImage?->detected_part ?? ucwords(str_replace('_', ' ', $screeningImage?->specific_view ?? $screeningImage?->view_type ?? $case->screening_path));
    $detectedViewKey = strtolower(trim(str_replace('_', ' ', $detectedView)));
    $threshold = $prediction?->modelVersion?->confidence_threshold;
@endphp

<div class="hero-bar">
    <div>
        <p class="page-context">{{ __("Farm case history") }}</p>
        <h1 class="page-title">{{ $case->case_number }}</h1>
        <p class="page-copy">Reported by {{ $case->submitter?->name ?? 'Unknown contributor' }}@if($case->submitter?->isArchived()) <span class="field-help">{{ __("(Archived)") }}</span>@endif @if($isSubmitter) <span class="field-help">{{ __("(You)") }}</span>@endif on {{ $case->created_at?->format('F j, Y g:i A') ?? $case->observed_at->format('F j, Y') }}.</p>
        @if(auth()->user()->role === 'monitoring_personnel' && ! $isSubmitter && $case->status !== 'closed')
            <p class="field-help" role="status">{{ __("You may add an accountable follow-up to this active report.") }}</p>
        @elseif(auth()->user()->role === 'monitoring_personnel' && ! $isSubmitter)
            <p class="field-help" role="status">{{ __("This case is closed and cannot receive further follow-ups.") }}</p>
        @endif
    </div>
    @if(auth()->user()->role === 'system_administrator')
        <a class="btn btn-secondary" href="{{ route('admin.index') }}">{{ __('Administration') }}</a>
    @else
        <a class="btn btn-secondary" href="{{ route('monitoring') }}">{{ __("Back to monitoring") }}</a>
    @endif
</div>

<section class="case-detail-grid">
<div class="case-detail-main">
    <article class="card card-pad">
        <div class="monitor-top"><div><h2 class="case-result-heading">{{ __("Saved screening result") }}</h2><p class="field-help">{{ __("Recorded when this case was submitted. Follow-up updates do not overwrite this result.") }}</p></div><span class="case-status {{ in_array($case->status,['worsening','referred']) ? 'danger' : 'warning' }}">Case {{ __($case->status) }}</span></div>
        @if($prediction)
            <section class="case-screening-record" aria-label="Original screening result">
                <div class="case-result-header"><span class="status-pill {{ $prediction->decision_status === 'conclusive' ? 'success' : 'warning' }}">{{ __($prediction->decision_status) }}</span><span class="field-help">Saved {{ $prediction->created_at?->format('M j, Y g:i A') }}</span></div>
                <div class="case-detected-view"><span class="detected-view-mark" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">@if($detectedViewKey === 'whole plant')<path d="M12 20V11"/><path d="M12 11C7.3 11 5.6 7.7 5.6 4.4 9.5 4.4 11.8 7.1 12 11Z"/><path d="M12 11c.2-3.9 2.5-6.6 6.4-6.6 0 3.3-1.7 6.6-6.4 6.6Z"/><path d="M12 13C8.5 13 6.8 10.8 6.8 8.3"/><path d="M12 13c3.5 0 5.2-2.2 5.2-4.7"/><path d="M8 20h8"/>@elseif($detectedViewKey === 'crown / upper leaves')<path d="M12 20v-5"/><path d="M12 15C7.4 15 5.8 11.7 5.8 7.4 9.5 7.4 11.6 10.2 12 15Z"/><path d="M12 15c.4-4.8 2.5-7.6 6.2-7.6 0 4.3-1.6 7.6-6.2 7.6Z"/><path d="M12 15c-2.5-3.8-1.2-7.9 0-10.6 1.2 2.7 2.5 6.8 0 10.6Z"/><path d="M8 20h8"/>@elseif($detectedViewKey === 'pseudostem')<path d="M9 20h6"/><path d="M10 20 9.2 7.2h5.6L14 20"/><path d="M9.4 11h5.2"/><path d="M9.2 7.2C10.2 5.1 11.1 4 12 4s1.8 1.1 2.8 3.2"/>@else<path d="M5 16c3.7 0 7.3-2.5 8.2-7.8C8 8.7 5.4 12.3 5 16Z"/><path d="M5 16l5.4-5.4"/><circle cx="16.5" cy="16.5" r="3.5"/><path d="m19 19 2 2"/>@endif</svg></span><div><span>{{ __("Detected image view") }}</span><strong>{{ $detectedView ?: 'Not recorded' }}</strong></div></div>
                <h3 class="case-result-title">{{ $prediction->display_label }}</h3><p class="case-result-message">{{ $prediction->result_message }}</p>
                <div class="confidence"><div class="confidence-head"><span>{{ __("Probability") }}</span><strong>{{ round($prediction->confidence * 100) }}%</strong></div><div class="confidence-track"><div class="confidence-fill" style="width:{{ max(0, min(100, round($prediction->confidence * 100))) }}%"></div></div><p class="field-help" style="margin-top:8px">@if($threshold !== null)Configured inconclusive threshold: {{ round($threshold * 100) }}%. @endif Probability reflects the model's relative certainty, not proof that disease is present.</p></div>
                <dl class="case-result-metadata"><div><dt>{{ __("Model") }}</dt><dd>{{ $prediction->modelVersion?->architecture ?? 'Model information not recorded' }}</dd></div><div><dt>{{ __("Version") }}</dt><dd>{{ $prediction->modelVersion?->version_name ?? 'Not recorded' }}</dd></div><div><dt>{{ __("Image quality") }}</dt><dd>{{ __($prediction->quality_status) }}</dd></div>@if($prediction->inference_time_ms)<div><dt>{{ __("Inference time") }}</dt><dd>{{ $prediction->inference_time_ms }} ms</dd></div>@endif</dl>
                @if(filled($prediction->quality_flags))<div class="case-quality-flags"><strong>{{ __("Result checks") }}</strong><div>@foreach($prediction->quality_flags as $flag)<span>{{ __($flag) }}</span>@endforeach</div></div>@endif
                <p class="case-result-disclaimer">{{ $prediction->disclaimer }}</p>
            </section>
        @else
            <p class="field-help">{{ __("No saved screening result is available for this case.") }}</p>
        @endif
        @if($advisory)
            <section class="case-advisory" aria-labelledby="case-advisory-title">
                <header class="case-advisory-head">
                    <div><h2 id="case-advisory-title">{{ __("Corresponding advisory information") }}</h2><p>{{ __($advisory['summary']) }}</p></div>
                    <span class="case-advisory-version">{{ __($advisory['record_label']) }}@if($advisory['version']) &middot; {{ $advisory['version'] }}@endif</span>
                </header>
                <h3>{{ __($advisory['title']) }}</h3>
                <div class="case-advisory-grid">
                    <section><h4>{{ __("Visible signs") }}</h4><ul>@foreach($advisory['signs'] as $item)<li>{{ __($item) }}</li>@endforeach</ul></section>
                    <section><h4>{{ __("General guidance") }}</h4><ul>@foreach($advisory['guidance'] as $item)<li>{{ __($item) }}</li>@endforeach</ul></section>
                    <section><h4>{{ __("Prevention practices") }}</h4><ul>@foreach($advisory['prevention'] as $item)<li>{{ __($item) }}</li>@endforeach</ul></section>
                    <section><h4>{{ __("Containment reminders") }}</h4><ul>@foreach($advisory['containment'] as $item)<li>{{ __($item) }}</li>@endforeach</ul></section>
                </div>
                <div class="case-advisory-consult"><strong>{{ __("Professional consultation") }}</strong><p>{{ __($advisory['consult']) }}</p></div>
                <footer><p>{{ __("This guidance supports the recorded preliminary result and is not a prescription or confirmed diagnosis.") }}</p><a href="{{ route('advisories', ['condition' => $prediction?->predicted_class]) }}">{{ __("Open advisory library") }}</a></footer>
            </section>
        @endif
        <dl class="meta-grid case-meta"><div class="meta-item"><dt>{{ __("Farm") }}</dt><dd>{{ $case->farmProfile?->farm_name ?: 'Not assigned' }}</dd></div><div class="meta-item"><dt>{{ __("Farm section") }}</dt><dd>{{ $case->farm_section ?: __('Not provided') }}</dd></div><div class="meta-item"><dt>{{ __("Banana tree codename") }}</dt><dd>{{ $case->tree_codename ?: __('Not provided') }}</dd></div><div class="meta-item"><dt>{{ __("Variety") }}</dt><dd>{{ $case->variety ?: __('Not provided') }}</dd></div><div class="meta-item"><dt>{{ __("Plant age") }}</dt><dd>{{ $case->plant_age ? $case->plant_age.' '.$case->plant_age_unit : __('Not provided') }}</dd></div><div class="meta-item"><dt>{{ __("Case status") }}</dt><dd>{{ __($case->status) }}</dd></div></dl>
        @if($case->symptom_notes)<div class="case-notes"><strong>{{ __("Visible symptoms reported") }}</strong><p>{{ $case->symptom_notes }}</p></div>@endif
    </article>

    <article class="card card-pad" style="margin-top:18px"><div class="section-head"><h2>{{ __("Case images") }}</h2><span class="field-help">{{ __("Stored privately") }}</span></div><div class="case-image-grid">@foreach($case->images as $image)<figure><img src="{{ route('cases.images.show',[$case,$image]) }}" alt="{{ $image->image_type === 'original' ? 'Original screening image' : 'Follow-up image' }}"><figcaption>{{ __($image->image_type) }} - {{ ucwords(str_replace('_',' ',$image->specific_view ?? $image->view_type)) }}</figcaption></figure>@endforeach</div></article>

    <article class="card card-pad" style="margin-top:18px"><div class="section-head"><h2>{{ __("Follow-up history") }}</h2><span class="field-help">{{ $case->followUps->count() }} update(s)</span></div>
        @forelse($case->followUps as $followUp)
            @php
                $followUpContributor = $followUp->creator?->name ?? $case->submitter?->name ?? 'Recorded prior to contributor tracking';
                $followUpContributorArchived = $followUp->creator?->isArchived() ?? $case->submitter?->isArchived() ?? false;
            @endphp
            <div class="history-entry"><span class="history-dot"></span><div><div class="history-head"><strong>{{ __($followUp->case_status) }}</strong><time>{{ $followUp->created_at->format('M j, Y g:i A') }}</time></div><p>{{ $followUp->observation }}</p>@if($followUp->action_taken)<small><b>{{ __("Action recorded:") }}</b> {{ $followUp->action_taken }}</small>@endif<small>Follow-up by {{ $followUpContributor }}@if($followUpContributorArchived) <span class="field-help">{{ __("(Archived)") }}</span>@endif @if($followUp->created_by === auth()->id()) <span class="field-help">{{ __("(You)") }}</span>@endif</small></div></div>
        @empty
            <p class="field-help">{{ __("No follow-up observations have been added.") }}</p>
        @endforelse
    </article>

    @if($canAddFollowUp)
        <article class="card card-pad" style="margin-top:18px"><h2>{{ __("Add follow-up observation") }}</h2>@if(! $isSubmitter)<p class="field-help" role="status">Following up on {{ $case->submitter?->name ?? 'the original contributor' }}'s report &mdash; this update will be recorded under your name ({{ auth()->user()->name }}).</p>@endif<form class="form-stack" method="POST" action="{{ route('cases.follow-ups.store',$case) }}" enctype="multipart/form-data">@csrf
            <label class="field"><span class="field-label">{{ __("Current observation") }}</span><textarea required name="observation" maxlength="2000" class="input" placeholder="{{ __("Describe visible changes since the previous record.") }}"></textarea></label>
            <label class="field"><span class="field-label">{{ __("Action taken") }}</span><textarea name="action_taken" maxlength="2000" class="input" placeholder="{{ __("Record field actions, consultation, or monitoring steps.") }}"></textarea></label>
            <div class="field-grid"><label class="field"><span class="field-label">{{ __("Updated case status") }}</span><select required name="case_status" class="input">@foreach(['open','improving','unchanged','worsening','referred','closed'] as $status)<option value="{{ $status }}">{{ __($status) }}</option>@endforeach</select></label><label class="field"><span class="field-label">{{ __("Optional follow-up image") }}</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="input"></label></div>
            <button class="btn btn-primary" type="submit">{{ __("Save follow-up") }}</button>
        </form></article>
    @elseif(auth()->user()->role === 'monitoring_personnel')
        <article class="card card-pad" style="margin-top:18px"><p class="field-help" role="status">{{ __("This case is closed. Follow-ups are locked to preserve the final record.") }}</p></article>
    @endif
</div>

<aside class="case-detail-side">
    <article class="card card-pad case-review-card" tabindex="0" aria-labelledby="case-review-heading">
        <p class="eyebrow" id="case-review-heading">{{ __("Farm owner review") }}</p>
        <h2>{{ __($case->review_status) }}</h2>
        @if($case->reviewer)
            <p class="field-help">Reviewed by {{ $case->reviewer->name }} on {{ $case->reviewed_at?->format('M j, Y') }}</p>
        @endif
        @if($case->review_notes)
            <p>{{ $case->review_notes }}</p>
        @endif
        @if(auth()->user()->role === 'farm_owner')
            <form class="form-stack" method="POST" action="{{ route('cases.review', $case) }}">
                @csrf
                <label class="field"><span class="field-label">{{ __("Review decision") }}</span>
                    <select name="review_status" required class="input">
                        <option value="reviewed">{{ __("Reviewed") }}</option>
                        <option value="needs_follow_up">{{ __("Needs follow-up") }}</option>
                        <option value="referred">{{ __("Recommend professional referral") }}</option>
                        <option value="closed">{{ __("Close case") }}</option>
                    </select>
                </label>
                <label class="field"><span class="field-label">{{ __("Owner notes") }}</span>
                    <textarea name="review_notes" maxlength="2000" class="input"></textarea>
                </label>
                <button class="btn btn-primary" type="submit">{{ __("Save owner review") }}</button>
            </form>
        @else
            <p class="field-help">{{ __("The Farm Owner reviews submitted reports. Historical AI results remain unchanged by review decisions.") }}</p>
        @endif

        <section class="owner-recommendation form-stack" id="owner-recommendation" aria-labelledby="owner-recommendation-heading">
            <h3 id="owner-recommendation-heading">{{ __('Owner recommendation') }}</h3>
            @if($case->owner_recommendation !== null)
                <div>
                    <p class="owner-recommendation-text">{{ $case->owner_recommendation }}</p>
                    <p class="field-help">
                        {{ __('Last saved by :name', ['name' => $case->recommendationAuthor?->name ?? __('Unknown owner')]) }}
                        @if($case->owner_recommendation_updated_at)
                            &middot; <time datetime="{{ $case->owner_recommendation_updated_at->toAtomString() }}">{{ $case->owner_recommendation_updated_at->format('Y-m-d H:i') }}</time>
                        @endif
                    </p>
                </div>
            @else
                <p class="field-help">{{ __('No owner recommendation added yet.') }}</p>
            @endif
            @if(auth()->user()->role === 'farm_owner')
                @php($draft = old('owner_recommendation', $case->owner_recommendation))
                <form class="form-stack" method="POST" action="{{ route('cases.recommendation.update', $case) }}">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label class="field-label" for="recommendation-text">{{ __('Recommendation for personnel') }}</label>
                        <textarea id="recommendation-text" class="input" name="owner_recommendation" required maxlength="1500"
                            aria-describedby="recommendation-help{{ $errors->recommendation->has('owner_recommendation') ? ' recommendation-error' : '' }}"
                            @error('owner_recommendation', 'recommendation') aria-invalid="true" @enderror>{{ is_string($draft) ? $draft : '' }}</textarea>
                        <p id="recommendation-help" class="field-help">{{ __('Add field instructions, follow-up guidance, or farm-level actions for personnel.') }}</p>
                        @error('owner_recommendation', 'recommendation')
                            <p class="alert alert-error" id="recommendation-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div><button class="btn btn-primary" type="submit">{{ $case->owner_recommendation !== null ? __('Update recommendation') : __('Save recommendation') }}</button></div>
                </form>
            @endif
        </section>
    </article>
    <article class="notice notice-amber"><span>{{ __("Seek professional assessment or laboratory confirmation for uncertain, low-confidence, serious, or worsening cases.") }}</span></article>
</aside>
</section>
@endsection
