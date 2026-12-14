<?php

namespace App\Http\Controllers;

use App\Models\CaseImage;
use App\Models\DiseaseClass;
use App\Models\FarmProfile;
use App\Models\FarmSection;
use App\Models\PlantCase;
use App\Models\Prediction;
use App\Services\AuditLogger;
use App\Services\PrototypeContentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CaseController extends Controller
{
    public function index(Request $request)
    {
        $farms = FarmProfile::query()->orderBy('farm_name')->get();
        $filters = $request->validate([
            'farm' => ['nullable', 'string', Rule::in(array_merge(['__unassigned'], $farms->modelKeys()))],
            'outcome' => ['nullable', Rule::in(['healthy', 'disease', 'inconclusive', 'unavailable'])],
            'q' => 'nullable|string|max:120',
            'block' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(['open', 'improving', 'unchanged', 'worsening', 'referred', 'closed'])],
            'review' => ['nullable', Rule::in(['pending', 'reviewed', 'needs_follow_up', 'referred', 'closed', 'self_recorded'])],
            'decision' => ['nullable', Rule::in(['conclusive', 'inconclusive'])],
            'report_scope' => ['nullable', Rule::in(['all', 'mine'])],
            'recorded_from' => ['nullable', 'required_with:recorded_to', 'date_format:Y-m-d'],
            'recorded_to' => ['nullable', 'required_with:recorded_from', 'date_format:Y-m-d', 'after_or_equal:recorded_from'],
        ]);

        $selectedFarm = $request->query->has('farm')
            ? ($filters['farm'] ?? '')
            : (string) ($request->user()->default_farm_profile_id ?? '');
        $selectedOutcome = $filters['outcome'] ?? '';
        $search = trim($filters['q'] ?? '');
        $selectedBlock = trim($filters['block'] ?? '');
        $selectedStatus = $filters['status'] ?? '';
        $selectedReview = $filters['review'] ?? '';
        $selectedDecision = $filters['decision'] ?? '';
        $selectedReportScope = $request->user()->role === 'monitoring_personnel'
            ? ($filters['report_scope'] ?? 'all')
            : 'all';
        $visibleCases = PlantCase::query()->visibleTo($request->user());
        if (isset($filters['recorded_from'], $filters['recorded_to'])) {
            $visibleCases->recordedBetween(CarbonImmutable::parse($filters['recorded_from']), CarbonImmutable::parse($filters['recorded_to']));
        }
        if ($selectedReportScope === 'mine') {
            $visibleCases->where('submitted_by', $request->user()->id);
        }
        $recordTotal = (clone $visibleCases)->count();
        if ($selectedFarm === '__unassigned') {
            $visibleCases->whereNull('farm_profile_id');
        } elseif ($selectedFarm !== '') {
            $visibleCases->where('farm_profile_id', $selectedFarm);
        }

        $reportedBlocks = (clone $visibleCases)
            ->selectRaw('farm_section, COUNT(*) as reports_count')
            ->groupBy('farm_section')
            ->get();

        $reportedBlockCounts = [];
        $reportedBlockLabels = [];
        foreach ($reportedBlocks as $reportedBlock) {
            $label = trim((string) $reportedBlock->farm_section);
            $key = $label === '' ? '__unassigned' : Str::lower($label);
            $reportedBlockCounts[$key] = ($reportedBlockCounts[$key] ?? 0) + (int) $reportedBlock->reports_count;
            if ($label !== '') {
                $reportedBlockLabels[$key] ??= $label;
            }
        }

        $blocks = FarmSection::query()
            ->when($selectedFarm === '__unassigned', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($selectedFarm !== '' && $selectedFarm !== '__unassigned', fn ($query) => $query->where('farm_profile_id', $selectedFarm))
            ->orderByDesc('active')
            ->orderBy('name')
            ->get()
            ->map(function (FarmSection $section) use ($reportedBlockCounts) {
                $key = Str::lower(trim($section->name));

                return [
                    'name' => $section->name,
                    'query' => $section->name,
                    'reports_count' => $reportedBlockCounts[$key] ?? 0,
                    'area_hectares' => $section->area_hectares,
                    'active' => $section->active,
                    'key' => $key,
                ];
            });

        $configuredBlockKeys = $blocks->pluck('key')->all();
        foreach ($reportedBlockLabels as $key => $label) {
            if (! in_array($key, $configuredBlockKeys, true)) {
                $blocks->push([
                    'name' => $label,
                    'query' => $label,
                    'reports_count' => $reportedBlockCounts[$key],
                    'area_hectares' => null,
                    'active' => true,
                    'key' => $key,
                ]);
            }
        }

        if (($reportedBlockCounts['__unassigned'] ?? 0) > 0) {
            $blocks->push([
                'name' => 'Unassigned block',
                'query' => '__unassigned',
                'reports_count' => $reportedBlockCounts['__unassigned'],
                'area_hectares' => null,
                'active' => true,
                'key' => '__unassigned',
            ]);
        }

        $query = (clone $visibleCases)
            ->with(['latestPrediction', 'submitter', 'farmProfile'])
            ->withCount('followUps');

        if ($selectedBlock === '__unassigned') {
            $query->where(function ($blockQuery) {
                $blockQuery->whereNull('farm_section')->orWhereRaw("TRIM(farm_section) = ''");
            });
        } elseif ($selectedBlock !== '') {
            $query->whereRaw('LOWER(TRIM(farm_section)) = ?', [Str::lower($selectedBlock)]);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($searchQuery) use ($like) {
                $searchQuery
                    ->whereLike('case_number', $like)
                    ->orWhereLike('farm_section', $like)
                    ->orWhereLike('tree_codename', $like)
                    ->orWhereLike('variety', $like)
                    ->orWhereLike('status', $like)
                    ->orWhereLike('review_status', $like)
                    ->orWhereLike('screening_path', $like)
                    ->orWhereHas('submitter', function ($submitterQuery) use ($like) {
                        $submitterQuery->whereLike('name', $like)->orWhereLike('email', $like);
                    })
                    ->orWhereHas('predictions', function ($predictionQuery) use ($like) {
                        $predictionQuery->whereLike('display_label', $like)->orWhereLike('predicted_class', $like);
                    });
            });
        }

        if ($selectedStatus !== '') {
            $query->where('status', $selectedStatus);
        }

        if ($selectedReview !== '') {
            $query->where('review_status', $selectedReview);
        }

        if ($selectedDecision !== '') {
            $query->whereHas('latestPrediction', function ($predictionQuery) use ($selectedDecision) {
                $predictionQuery->where('decision_status', $selectedDecision);
            });
        }

        if ($selectedOutcome !== '') {
            $query->outcome($selectedOutcome);
        }

        $cases = $query->latest('observed_at')->paginate(12)->withQueryString();

        return view('cases.index', compact(
            'farms',
            'selectedFarm',
            'selectedOutcome',
            'blocks',
            'cases',
            'recordTotal',
            'search',
            'selectedBlock',
            'selectedStatus',
            'selectedReview',
            'selectedDecision',
            'selectedReportScope',
        ));
    }

    public function show(Request $request, PlantCase $case, PrototypeContentService $content)
    {
        $this->authorizeCaseRead($request, $case);
        $case->load(['submitter', 'reviewer', 'recommendationAuthor', 'farmProfile', 'images', 'latestPrediction.modelVersion', 'latestPrediction.advisory.disease', 'followUps.creator']);
        $advisory = $this->advisoryFor($case->latestPrediction, $content);

        return view('cases.show', compact('case', 'advisory'));
    }

    private function advisoryFor(?Prediction $prediction, PrototypeContentService $content): ?array
    {
        if (! $prediction) return null;

        $fallbacks = $content->advisories();
        $key = array_key_exists($prediction->predicted_class, $fallbacks)
            ? $prediction->predicted_class
            : 'inconclusive';
        $fallback = $fallbacks[$key];
        $advisory = $prediction->advisory;

        if (! $advisory && $key !== 'inconclusive') {
            $advisory = DiseaseClass::query()
                ->where('technical_name', $key)
                ->with('activeAdvisory')
                ->first()?->activeAdvisory;
            $advisory?->loadMissing('disease');
        }

        if (! $advisory) {
            return $fallback + ['version' => null, 'record_label' => 'Reference advisory'];
        }

        return [
            'title' => $advisory->disease?->display_name ?? $fallback['title'],
            'summary' => $advisory->disease?->description ?: $fallback['summary'],
            'signs' => $this->advisoryLines($advisory->visible_signs),
            'prevention' => $this->advisoryLines($advisory->prevention),
            'containment' => $this->advisoryLines($advisory->containment_reminders),
            'guidance' => $this->advisoryLines($advisory->general_guidance),
            'consult' => $advisory->consultation_guidance,
            'tone' => $fallback['tone'],
            'version' => $advisory->version_label,
            'record_label' => $prediction->advisory_id
                ? 'Advisory saved with this screening'
                : 'Current corresponding advisory',
        ];
    }

    private function advisoryLines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $value))));
    }

    public function image(Request $request, PlantCase $case, CaseImage $image)
    {
        $this->authorizeCaseRead($request, $case);
        abort_unless($image->case_id === $case->id, 404);
        abort_unless(Storage::disk($image->storage_disk)->exists($image->storage_path), 404);

        return Storage::disk($image->storage_disk)->response($image->storage_path, null, ['Content-Type' => $image->mime_type]);
    }

    public function review(Request $request, PlantCase $case, AuditLogger $audit)
    {
        $this->authorizeCaseRead($request, $case);
        $data = $request->validate([
            'review_status' => 'required|in:reviewed,needs_follow_up,referred,closed',
            'review_notes' => 'nullable|string|max:2000',
        ]);

        $updates = $data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()];
        if ($data['review_status'] === 'referred') {
            $updates += ['status' => 'referred', 'referred_at' => now()];
        }
        if ($data['review_status'] === 'closed') {
            $updates += ['status' => 'closed', 'closed_at' => now()];
        }
        $case->update($updates);
        $audit->record('case.owner_reviewed', $case, metadata: ['review_status' => $data['review_status']]);

        return back()->with('success', 'Owner review saved without changing the historical prediction.');
    }

    public function updateRecommendation(Request $request, PlantCase $case, AuditLogger $audit)
    {
        $this->authorizeCaseRead($request, $case);
        $data = $request->validateWithBag('recommendation', [
            'owner_recommendation' => ['bail', 'required', 'string', 'max:1500'],
        ], [
            'owner_recommendation.required' => __('Enter an owner recommendation.'),
            'owner_recommendation.string' => __('The owner recommendation must be text.'),
            'owner_recommendation.max' => __('Use 1,500 characters or fewer.'),
        ]);

        $case->getConnection()->transaction(function () use ($request, $case, $audit, $data) {
            $case->update($data + [
                'owner_recommendation_by' => $request->user()->id,
                'owner_recommendation_updated_at' => now(),
            ]);
            $audit->record('case.owner_recommendation_saved', $case);
        });

        return redirect()->route('cases.show', $case)
            ->with('success', __('Owner recommendation saved.'));
    }

    private function authorizeCaseRead(Request $request, PlantCase $case): void
    {
        abort_unless($case->isReportable(), 404);
        abort_unless($case->isVisibleTo($request->user()), 403);
    }
}
