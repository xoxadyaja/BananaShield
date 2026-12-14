@extends('layouts.app')
@section('title', 'New AI screening - BananaShield')
@section('content')
@php($preferredImageSource = auth()->user()->preferred_image_source ?? 'ask')
<div class="hero-bar screening-hero"><div><h1 class="page-title">{{ __("Upload a clear banana plant image.") }}</h1><p class="page-copy">{{ __("BananaShield automatically analyzes the visible banana area before generating a preliminary screening result.") }}</p></div></div>

<div class="stepper" aria-label="Screening progress">
    <div class="step current" data-step="1"><span class="step-num">1</span><span>{{ __("Add image") }}</span></div><span class="step-line" data-line="1"></span>
    <div class="step" data-step="2"><span class="step-num">2</span><span>{{ __("Plant context") }}</span></div><span class="step-line" data-line="2"></span>
    <div class="step" data-step="3"><span class="step-num">3</span><span>{{ __("Result") }}</span></div>
</div>

<form id="screening-form" method="POST" action="{{ route('screenings.store') }}" enctype="multipart/form-data">@csrf
<input type="hidden" name="part_detection_receipt" id="part-detection-receipt" value="">
<div class="screening-layout"><div>
    <section class="card form-section wizard-panel current" data-panel="1">
        <div class="form-section-title"><div><h2>{{ __("Add a clear photograph") }}</h2><span class="field-help">JPEG, PNG, or WEBP &middot; up to 5 MB</span></div></div>
        <div class="field-grid capture-layout">
            <div class="upload-box" id="upload-box"><input required accept="image/jpeg,image/png,image/webp" type="file" name="image" id="image-input" class="upload-input"><div id="upload-prompt"><span class="upload-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h4l2-2h4l2 2h4v12H4z"/><circle cx="12" cy="13" r="3"/></svg></span><b>{{ __("Add a banana plant photo") }}</b><small>{{ __("Use natural light, keep the main plant area in focus, and avoid blur or obstruction.") }}</small><div class="upload-actions"><button class="btn {{ $preferredImageSource === 'camera' ? 'btn-primary' : 'btn-secondary' }}" type="button" data-image-picker="camera">{{ __("Capture photo") }}</button><button class="btn {{ $preferredImageSource === 'upload' ? 'btn-primary' : 'btn-secondary' }}" type="button" data-image-picker="upload">{{ __("Choose from device") }}</button></div></div><div class="preview-shell" id="preview-shell" hidden><img id="image-preview" src="{{ asset('images/banana-field.svg') }}" alt="Selected banana plant image preview"><button class="btn btn-secondary preview-replace" type="button" data-image-picker="upload">{{ __("Choose another image") }}</button></div></div>
            <aside class="card capture-guidelines" aria-labelledby="capture-guidelines-title"><div class="help-top"><span class="feature-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 18h6M10 22h4M8 14c-1-1-2-3-2-5a6 6 0 1 1 12 0c0 2-1 4-2 5l-1 2H9z"/></svg></span><h3 id="capture-guidelines-title">{{ __("Image Capturing Guidelines") }}</h3><p>{{ __("Clear photos help the system produce a useful preliminary result.") }}</p></div><ul class="capture-guide-list"><li><span class="capture-guide-check" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 12 4 4 8-9"/></svg></span><span>{{ __("Use sufficient natural light") }}</span></li><li><span class="capture-guide-check" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 12 4 4 8-9"/></svg></span><span>{{ __("Keep the banana plant area centered") }}</span></li><li><span class="capture-guide-check" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 12 4 4 8-9"/></svg></span><span>{{ __("Avoid blur, obstruction, and digital zoom") }}</span></li><li><span class="capture-guide-check" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 12 4 4 8-9"/></svg></span><span>{{ __("Retake images that do not clearly show the plant") }}</span></li></ul></aside>
        </div>

        <section class="part-detection" id="part-detection" role="status" aria-live="polite" aria-atomic="true" tabindex="-1" hidden>
            <span class="part-detection-mark" aria-hidden="true"><span class="detection-scan detection-scan-outer"></span><span class="detection-scan detection-scan-inner"></span><svg class="icon detection-icon" id="detection-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c8 0 15-5 16-16-8 1-15 8-16 16Z"/></svg><span class="detection-spark detection-spark-one"></span><span class="detection-spark detection-spark-two"></span></span>
            <div class="part-detection-copy"><span class="part-detection-label" id="part-detection-label">{{ __("Banana plant validation") }}</span><h3 id="part-detection-title">{{ __("Analyzing image...") }}</h3><p id="part-detection-message">{{ __("Gemini is checking whether the image shows a banana plant and identifying the primary plant view.") }}</p><strong id="detected-part" hidden></strong><div class="part-detection-actions" id="part-detection-actions" hidden><button class="btn btn-secondary" type="button" data-image-picker="camera">{{ __("Capture another image") }}</button><button class="btn btn-secondary" type="button" data-image-picker="upload">{{ __("Choose another image") }}</button></div></div>
        </section>

        <div class="wizard-actions wizard-actions-end"><button class="btn btn-primary" id="continue-to-context" type="button" data-next="2" disabled>{{ __("Continue to context") }}</button></div>
    </section>

    <section class="card form-section wizard-panel" data-panel="2" hidden>
        <div class="form-section-title"><div><h2>{{ __("Add available plant context") }}</h2><span class="field-help">{{ __("Stored with the farm case; not used as model input") }}</span></div></div>
        <div class="field-grid">
            <label class="field"><span class="field-label">{{ __("Banana variety") }}</span><select name="variety" class="input"><option value="">{{ __("Not provided") }}</option>@foreach(['Cardava','Binangay','Tundan','Other','Unknown'] as $variety)<option value="{{ __($variety) }}" @selected(old('variety')===$variety)>{{ __($variety) }}</option>@endforeach</select></label>
            <label class="field"><span class="field-label">{{ __("Observation date") }}</span><input required type="date" name="observed_at" value="{{ old('observed_at', date('Y-m-d')) }}" class="input"></label>
            <label class="field"><span class="field-label">{{ __("Approximate plant age") }}</span><input type="number" min="1" max="3650" name="plant_age" value="{{ old('plant_age') }}" class="input" placeholder="{{ __("Example: 8") }}"></label>
            <label class="field"><span class="field-label">{{ __("Age unit") }}</span><select name="plant_age_unit" class="input"><option value="">{{ __("Not provided") }}</option><option value="weeks" @selected(old('plant_age_unit')==='weeks')>{{ __("Weeks") }}</option><option value="months" @selected(old('plant_age_unit')==='months')>{{ __("Months") }}</option><option value="years" @selected(old('plant_age_unit')==='years')>{{ __("Years") }}</option></select></label>
            <label class="field"><span class="field-label">{{ __("Farm") }} <small>{{ __("Registered farms only") }}</small></span><select id="farm-profile-select" name="farm_profile_id" class="input" @disabled($farms->isEmpty()) @required($farms->isNotEmpty())><option value="">{{ $farms->isEmpty() ? __('No registered farms available') : __('Select a farm') }}</option>@foreach($farms as $farm)<option value="{{ $farm->id }}" @selected((string) old('farm_profile_id', auth()->user()->default_farm_profile_id) === (string) $farm->id)>{{ $farm->farm_name }}{{ $farm->municipality ? ' — '.$farm->municipality : '' }}</option>@endforeach</select><small class="field-help">{{ __("Choose the farm where this screening was recorded.") }}</small></label>
            <label class="field"><span class="field-label">{{ __("Farm section or block") }} <small>{{ __("Registered blocks only") }}</small></span><select id="farm-section-select" name="farm_section_id" class="input" required disabled><option value="">{{ __("Choose a farm first") }}</option></select><small class="field-help">{{ __("Only blocks belonging to the selected farm are shown.") }}</small></label>
            <label class="field"><span class="field-label">{{ __("Plant codename") }} <small>{{ __("Registered codenames only") }}</small></span><select id="plant-codename-select" name="tree_codename" class="input" disabled><option value="">{{ __("Choose a block first") }}</option></select><small class="field-help">{{ __("Only plant codenames registered in the selected block are shown.") }}</small></label>
            <label class="field field-full"><span class="field-label">{{ __("Visible observations") }} <span class="field-help">{{ __("Optional") }}</span></span><textarea name="symptom_notes" class="input" maxlength="2000" placeholder="{{ __("Describe only what you can see, such as yellowing, spots, or wilting.") }}">{{ old('symptom_notes') }}</textarea></label>
        </div>
        <div class="wizard-actions"><button class="btn btn-secondary" type="button" data-back="1">{{ __("Back") }}</button><button class="btn btn-primary" type="submit">{{ __("Run disease screening") }}</button></div>
    </section>
</div>

</div>
</form>

<div class="processing-overlay" id="processing-overlay" aria-hidden="true" role="status" aria-live="polite">
    <div class="processing-card">
        <div class="processing-visual" aria-hidden="true">
            <span class="processing-orbit processing-orbit-outer"></span>
            <span class="processing-orbit processing-orbit-inner"></span>
            <div class="processing-mark"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 18.8C9.5 18.5 15.3 14.9 17.9 5.2 10.4 5.6 5.7 11 4.5 18.8Z"/><path d="M4.5 18.8 13.2 10"/></svg></div>
            <span class="processing-spark processing-spark-one"></span>
            <span class="processing-spark processing-spark-two"></span>
        </div>
        <h2>{{ __("Creating your preliminary result") }}</h2>
        <p class="processing-copy">{{ __("Your detected plant view is ready. BananaShield is preparing the image for the separate EfficientNet-B0 screening step.") }}</p>
        <div class="processing-progress" aria-label="Screening in progress"><span></span></div>
        <ol class="processing-steps"><li class="active">{{ __("Confirming the detected plant view") }}</li><li>{{ __("Preparing the accepted image") }}</li><li>{{ __("Running EfficientNet-B0 disease classification") }}</li><li>{{ __("Saving the farm case and advisory") }}</li></ol>
        <p class="processing-note">{{ __("Keep this page open. Failed requests do not create a completed prediction record.") }}</p>
    </div>
</div>
@endsection
@push('scripts')<script>
const input=document.getElementById('image-input');
const preview=document.getElementById('image-preview');
const previewShell=document.getElementById('preview-shell');
const prompt=document.getElementById('upload-prompt');
const form=document.getElementById('screening-form');
const overlay=document.getElementById('processing-overlay');
const processingSteps=[...document.querySelectorAll('.processing-steps li')];
const detection=document.getElementById('part-detection');
const detectionTitle=document.getElementById('part-detection-title');
const detectionMessage=document.getElementById('part-detection-message');
const detectionLabel=document.getElementById('part-detection-label');
const detectedPart=document.getElementById('detected-part');
const detectionIcon=document.getElementById('detection-icon');
const detectionActions=document.getElementById('part-detection-actions');
const detectionReceipt=document.getElementById('part-detection-receipt');
const continueButton=document.getElementById('continue-to-context');
const farmSelect=document.getElementById('farm-profile-select');
const blockSelect=document.getElementById('farm-section-select');
const plantSelect=document.getElementById('plant-codename-select');
const detectionUrl=@json(route('screenings.detect-part'));
const farmDirectory=@json($farms->mapWithKeys(fn ($farm) => [(string) $farm->id => $farm->sections->map(fn ($section) => ['id' => $section->id, 'name' => $section->name, 'codenames' => $section->plant_codenames ?? []])->values()]));
const selectedBlock=@json(old('farm_section_id'));
const selectedPlant=@json(old('tree_codename'));
const panels=[...document.querySelectorAll('.wizard-panel')];
const steps=[...document.querySelectorAll('.step')];
const lines=[...document.querySelectorAll('.step-line')];
let detectionRequest;
let previewUrl;
let processingTimers=[];

const defaultDetectionIcon='<path d="M4 20c8 0 15-5 16-16-8 1-15 8-16 16Z"/>';
const plantViewIcons={
    'Leaf':'<path d="M5 16c3.7 0 7.3-2.5 8.2-7.8C8 8.7 5.4 12.3 5 16Z"/><path d="M5 16l5.4-5.4"/><circle cx="16.5" cy="16.5" r="3.5"/><path d="m19 19 2 2"/>',
    'Crown / Upper Leaves':'<path d="M12 20v-5"/><path d="M12 15C7.4 15 5.8 11.7 5.8 7.4 9.5 7.4 11.6 10.2 12 15Z"/><path d="M12 15c.4-4.8 2.5-7.6 6.2-7.6 0 4.3-1.6 7.6-6.2 7.6Z"/><path d="M12 15c-2.5-3.8-1.2-7.9 0-10.6 1.2 2.7 2.5 6.8 0 10.6Z"/><path d="M8 20h8"/>',
    'Pseudostem':'<path d="M9 20h6"/><path d="M10 20 9.2 7.2h5.6L14 20"/><path d="M9.4 11h5.2"/><path d="M9.2 7.2C10.2 5.1 11.1 4 12 4s1.8 1.1 2.8 3.2"/>',
    'Whole Plant':'<path d="M12 20V11"/><path d="M12 11C7.3 11 5.6 7.7 5.6 4.4 9.5 4.4 11.8 7.1 12 11Z"/><path d="M12 11c.2-3.9 2.5-6.6 6.4-6.6 0 3.3-1.7 6.6-6.4 6.6Z"/><path d="M12 13C8.5 13 6.8 10.8 6.8 8.3"/><path d="M12 13c3.5 0 5.2-2.2 5.2-4.7"/><path d="M8 20h8"/>'
};

function setProcessingStep(number){
    processingSteps.forEach((step,index)=>{
        const stepNumber=index+1;
        const completed=stepNumber<number;
        const active=stepNumber===number;
        step.classList.toggle('completed',completed);
        step.classList.toggle('active',active);
        step.toggleAttribute('aria-current',active);
    });
}

function startProcessingSteps(){
    processingTimers.forEach(clearTimeout);
    processingTimers=[];
    setProcessingStep(1);
    [2,3,4].forEach((step,index)=>{
        processingTimers.push(window.setTimeout(()=>setProcessingStep(step),[700,1500,2400][index]));
    });
}

function setDetectionIcon(part=''){
    detectionIcon.innerHTML=plantViewIcons[part]||defaultDetectionIcon;
}

function setDetectionState(state,{title,message,part='',label={{ Illuminate\Support\Js::from(__('Banana plant validation')) }},receipt=''}={}){
    detection.hidden=false;
    detection.dataset.state=state;
    detectionTitle.textContent=title;
    detectionMessage.textContent=message;
    detectionLabel.textContent=label;
    detectedPart.textContent=({{ Illuminate\Support\Js::from(['Leaf' => __('Leaf'), 'Pseudostem' => __('Pseudostem'), 'Whole Plant' => __('Whole Plant')]) }})[part]||part;
    detectedPart.hidden=!part;
    setDetectionIcon(state==='valid'?part:'');
    detectionActions.hidden=state==='analyzing';
    detectionReceipt.value=receipt;
    continueButton.disabled=state!=='valid';
}

function openImagePicker(source){
    if(source==='camera') input.setAttribute('capture','environment');
    else input.removeAttribute('capture');
    input.click();
}

async function analyzeImage(file){
    detectionRequest?.abort();
    detectionRequest=new AbortController();
    setDetectionState('analyzing',{
        title:{{ Illuminate\Support\Js::from(__('Analyzing image...')) }},
        message:{{ Illuminate\Support\Js::from(__('Identifying the plant view.')) }}
    });

    if(!['image/jpeg','image/png','image/webp'].includes(file.type)){
        setDetectionState('error',{title:{{ Illuminate\Support\Js::from(__('Unsupported image format')) }},message:{{ Illuminate\Support\Js::from(__('Choose a JPG, PNG, or WebP image.')) }}});
        return;
    }
    if(file.size>5*1024*1024){
        setDetectionState('error',{title:{{ Illuminate\Support\Js::from(__('Image is too large')) }},message:{{ Illuminate\Support\Js::from(__('Choose an image that is 5 MB or smaller.')) }}});
        return;
    }

    const body=new FormData();
    body.append('image',file);
    try{
        const response=await fetch(detectionUrl,{
            method:'POST',
            headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value},
            body,
            signal:detectionRequest.signal
        });
        const data=await response.json();
        if(!response.ok){
            const validationMessage=data.errors?.image?.[0]||data.message||{{ Illuminate\Support\Js::from(__('Image analysis is temporarily unavailable. Please try again.')) }};
            setDetectionState('error',{title:{{ Illuminate\Support\Js::from(__('Image cannot be analyzed')) }},message:validationMessage});
            return;
        }
        if(data.is_banana_image===false){
            setDetectionState('invalid',{
                title:{{ Illuminate\Support\Js::from(__('Invalid banana image')) }},
                message:{{ Illuminate\Support\Js::from(__('The submitted image does not appear to contain a banana plant. Please capture or upload a clear image of the banana plant.')) }}
            });
            return;
        }
        if(data.usable!==true||data.part==='Unknown'){
            setDetectionState('unclear',{
                title:{{ Illuminate\Support\Js::from(__('Image cannot be analyzed')) }},
                message:{{ Illuminate\Support\Js::from(__('We detected a possible banana plant, but the image is not clear enough. Please capture another image with proper lighting, focus, and visibility.')) }}
            });
            return;
        }
        if(!data.detection_receipt){
            setDetectionState('error',{
                title:{{ Illuminate\Support\Js::from(__('Image analysis is incomplete')) }},
                message:{{ Illuminate\Support\Js::from(__('The image was recognized, but its secure analysis receipt is missing. Please try again.')) }}
            });
            return;
        }
        setDetectionState('valid',{
            title:{{ Illuminate\Support\Js::from(__('Detected image view')) }},
            message:{{ Illuminate\Support\Js::from(__('The banana plant image is ready for disease screening.')) }},
            part:data.part,
            label:{{ Illuminate\Support\Js::from(__('Ready for disease screening')) }},
            receipt:data.detection_receipt
        });
    }catch(error){
        if(error.name==='AbortError') return;
        setDetectionState('error',{
            title:{{ Illuminate\Support\Js::from(__('Image analysis is unavailable')) }},
            message:{{ Illuminate\Support\Js::from(__('We could not reach the image-analysis service. Check your connection and try again.')) }}
        });
    }
}

function validateStep(number){
    if(number===1&&!detectionReceipt.value){
        detection.focus();
        return false;
    }
    for(const field of document.querySelector(`[data-panel="${number}"]`).querySelectorAll('input,select,textarea')){
        if(!field.checkValidity()){
            field.reportValidity();
            return false;
        }
    }
    return true;
}

function showStep(number){
    panels.forEach(panel=>{
        const active=Number(panel.dataset.panel)===number;
        panel.hidden=!active;
        panel.classList.toggle('current',active);
    });
    steps.forEach(step=>{
        const value=Number(step.dataset.step);
        step.classList.toggle('current',value===number);
        step.classList.toggle('completed',value<number);
    });
    lines.forEach(line=>line.classList.toggle('completed',Number(line.dataset.line)<number));
    window.scrollTo({top:document.querySelector('.stepper').offsetTop-95,behavior:'smooth'});
}

function setOptions(select,options,placeholder,selected=''){
    select.replaceChildren(new Option(placeholder,''));
    options.forEach(option=>select.add(new Option(option.label,option.value,false,String(option.value)===String(selected))));
    select.disabled=options.length===0;
}

function syncPlants(selected=''){
    const block=(farmDirectory[farmSelect?.value]||[]).find(item=>String(item.id)===String(blockSelect?.value));
    const plants=(block?.codenames||[]).map(codename=>({value:codename,label:codename}));
    setOptions(plantSelect,plants,block?(plants.length?{{ Illuminate\Support\Js::from(__('Select a plant codename')) }}:{{ Illuminate\Support\Js::from(__('No plant codenames registered')) }}):{{ Illuminate\Support\Js::from(__('Choose a block first')) }},selected);
}

function syncBlocks(selected='',plant=''){
    const blocks=farmDirectory[farmSelect?.value]||[];
    setOptions(blockSelect,blocks.map(block=>({value:block.id,label:block.name})),farmSelect?.value?(blocks.length?{{ Illuminate\Support\Js::from(__('Select a block')) }}:{{ Illuminate\Support\Js::from(__('No registered blocks in this farm')) }}):{{ Illuminate\Support\Js::from(__('Choose a farm first')) }},selected);
    syncPlants(plant);
}

farmSelect?.addEventListener('change',()=>syncBlocks());
blockSelect?.addEventListener('change',()=>syncPlants());
if(farmSelect?.value) syncBlocks(selectedBlock,selectedPlant);

document.querySelectorAll('[data-image-picker]').forEach(button=>button.addEventListener('click',()=>openImagePicker(button.dataset.imagePicker)));
document.querySelectorAll('[data-next]').forEach(button=>button.addEventListener('click',()=>{
    const current=Number(button.closest('[data-panel]').dataset.panel);
    if(validateStep(current)) showStep(Number(button.dataset.next));
}));
document.querySelectorAll('[data-back]').forEach(button=>button.addEventListener('click',()=>showStep(Number(button.dataset.back))));

input?.addEventListener('change',()=>{
    const file=input.files?.[0];
    if(!file) return;
    if(previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl=URL.createObjectURL(file);
    preview.src=previewUrl;
    previewShell.hidden=false;
    prompt.hidden=true;
    detectionReceipt.value='';
    continueButton.disabled=true;
    analyzeImage(file);
});

form?.addEventListener('submit',event=>{
    if(!detectionReceipt.value){
        event.preventDefault();
        showStep(1);
        detection.focus();
        return;
    }
    if(!form.checkValidity()) return;
    startProcessingSteps();
    overlay.classList.add('visible');
    overlay.setAttribute('aria-hidden','false');
    document.body.style.overflow='hidden';
});
</script>@endpush
