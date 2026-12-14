@extends('layouts.app')
@section('title', 'Preliminary result - BananaShield')
@section('content')
@if($result['mock_fallback'] ?? false)
<div class="alert alert-success"><span><strong>{{ __("Transparent mock mode:") }}</strong> {{ __("this demonstration output was generated locally because a trained, validated model file is not active. The case workflow and safeguards remain functional.") }}</span></div>
@endif
@if($isDemo ?? false)<div class="alert alert-success"><span><strong>{{ __("Sample result:") }}</strong> {{ __("this preview was not generated from an upload and was not saved as a case.") }}</span></div>@endif

<div class="hero-bar"><div><p class="eyebrow">{{ ($isDemo ?? false) ? 'Demonstration preview' : ($case ? 'Screening complete and case saved' : 'Screening complete') }}</p><h1 class="page-title">{{ __("Preliminary visual-screening result") }}</h1><p class="page-copy">{{ __("Interpret the model output together with image quality, confidence, advisory guidance, and the diagnostic limitation.") }}</p></div><a class="btn btn-secondary" href="{{ route('screenings.create') }}">{{ __("New screening") }}</a></div>

<article class="card result-hero">
    <section class="result-copy">
        <span class="status-pill">{{ ucwords($result['decision_status']) }}</span>
        @php($detectedView = $result['detected_part'] ?? ($caseImage ?? null)?->detected_part ?? 'Not recorded')
        @php($detectedViewKey = strtolower(trim(str_replace('_', ' ', $detectedView))))
        <div class="detected-view"><span class="detected-view-mark" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">@if($detectedViewKey === 'whole plant')<path d="M12 20V11"/><path d="M12 11C7.3 11 5.6 7.7 5.6 4.4 9.5 4.4 11.8 7.1 12 11Z"/><path d="M12 11c.2-3.9 2.5-6.6 6.4-6.6 0 3.3-1.7 6.6-6.4 6.6Z"/><path d="M12 13C8.5 13 6.8 10.8 6.8 8.3"/><path d="M12 13c3.5 0 5.2-2.2 5.2-4.7"/><path d="M8 20h8"/>@elseif($detectedViewKey === 'crown / upper leaves')<path d="M12 20v-5"/><path d="M12 15C7.4 15 5.8 11.7 5.8 7.4 9.5 7.4 11.6 10.2 12 15Z"/><path d="M12 15c.4-4.8 2.5-7.6 6.2-7.6 0 4.3-1.6 7.6-6.2 7.6Z"/><path d="M12 15c-2.5-3.8-1.2-7.9 0-10.6 1.2 2.7 2.5 6.8 0 10.6Z"/><path d="M8 20h8"/>@elseif($detectedViewKey === 'pseudostem')<path d="M9 20h6"/><path d="M10 20 9.2 7.2h5.6L14 20"/><path d="M9.4 11h5.2"/><path d="M9.2 7.2C10.2 5.1 11.1 4 12 4s1.8 1.1 2.8 3.2"/>@else<path d="M5 16c3.7 0 7.3-2.5 8.2-7.8C8 8.7 5.4 12.3 5 16Z"/><path d="M5 16l5.4-5.4"/><circle cx="16.5" cy="16.5" r="3.5"/><path d="m19 19 2 2"/>@endif</svg></span><div><span>{{ __("Detected image view") }}</span><strong>{{ $detectedView }}</strong></div></div>
        <p class="eyebrow" style="margin-top:26px">{{ __("Supported model category") }}</p>
        <h2 class="result-title">{{ $result['display_label'] }}</h2>
        <p class="result-message">{{ $result['message'] }}</p>
        <div class="confidence"><div class="confidence-head"><span>{{ __("Probability") }}</span><strong>{{ round($result['confidence'] * 100) }}%</strong></div><div class="confidence-track"><div class="confidence-fill" style="width:{{ max(0,min(100,round($result['confidence']*100))) }}%"></div></div><p class="field-help" style="margin-top:8px">Configured inconclusive threshold: {{ round($result['confidence_threshold'] * 100) }}%. Probability reflects the model's relative certainty, not proof that disease is present.</p></div>
        @if(!($isDemo ?? false) && $case)<div class="result-case-link"><div><strong>Farm case {{ $case->case_number }}</strong><small>{{ __("Saved privately for monitoring, review, and follow-up.") }}</small></div><a class="btn btn-primary" href="{{ route('cases.show',$case) }}">{{ __("Open case record") }}</a></div>@endif
    </section>
    <figure class="result-visual result-photo">
        @if(!($isDemo ?? false) && $case && isset($caseImage))
            <img alt="Submitted banana plant image" src="{{ route('cases.images.show',[$case,$caseImage]) }}">
        @else
            <img alt="Sample banana leaf visual" src="{{ asset('images/banana-field.svg') }}">
        @endif
        <figcaption>{{ ($isDemo ?? false) ? 'Sample image for this demonstration.' : 'Submitted image shown for record review. BananaShield does not claim lesion segmentation or infected-area measurement.' }}</figcaption>
    </figure>
</article>

<section class="card card-pad result-explanation"><div class="form-section-title"><span class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg></span><div><h2>{{ __("Image-quality reminder") }}</h2><span class="field-help">{{ __("Lighting, camera angle, distance, background, severity, plant age, and the photographed plant part can affect classification.") }}</span></div></div><p>{{ __("If the plant view is unclear, symptoms are unsupported, confidence is low, or the plant is worsening, retake the image or seek qualified agricultural assessment or laboratory confirmation.") }}</p></section>

<section class="card result-advisory advisory-{{ $advisory['tone'] }}">
    <header class="result-advisory-head"><div class="advisory-symbol {{ $advisory['tone'] }}"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg></div><div><p class="eyebrow">{{ __("Corresponding advisory information") }}</p><h2>{{ __($advisory['title']) }}</h2><p>{{ __($advisory['summary']) }}</p></div></header>
    <div class="recommendation-grid">
        <article class="recommendation-block recommendation-primary"><span class="recommendation-kicker">{{ __("General guidance") }}</span><h3>{{ __("Suggested next steps") }}</h3><ul>@foreach($advisory['guidance'] as $item)<li>{{ $item }}</li>@endforeach</ul></article>
        <article class="recommendation-block"><span class="recommendation-kicker">{{ __("Prevention") }}</span><h3>{{ __("Risk-reduction practices") }}</h3><ul>@foreach($advisory['prevention'] as $item)<li>{{ $item }}</li>@endforeach</ul></article>
        <article class="recommendation-block"><span class="recommendation-kicker">{{ __("Containment") }}</span><h3>{{ __("Field reminders") }}</h3><ul>@foreach($advisory['containment'] as $item)<li>{{ $item }}</li>@endforeach</ul></article>
    </div>
    <div class="consult-action"><span class="consult-action-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h9a4 4 0 0 1 4 4z"/></svg></span><div><strong>{{ __("Professional consultation") }}</strong><p>{{ __($advisory['consult']) }}</p></div></div>
    <footer class="result-advisory-footer"><p>{{ __("General educational guidance automatically matched to a preliminary class; not a prescription or confirmed diagnosis.") }}</p><a class="btn btn-secondary" href="{{ route('advisories',['condition'=>$result['predicted_class']]) }}">{{ __("Open advisory library") }}</a></footer>
</section>
@endsection
