<?php

namespace App\Http\Controllers;

use App\Models\FarmProfile;
use App\Models\PlantCase;
use App\Models\Prediction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    private const DISEASES = [
        'black_sigatoka' => 'Black Sigatoka',
        'fusarium_wilt' => 'Fusarium Wilt',
        'banana_bunchy_top_disease' => 'Banana Bunchy Top Disease',
    ];

    public function __invoke(Request $request)
    {
        $farms = FarmProfile::query()->with('sections')->orderBy('farm_name')->get();
        $farm = $request->query->has('farm')
            ? $request->query('farm')
            : (string) ($request->user()->default_farm_profile_id ?? '');
        $validFarms = array_merge(['__unassigned'], array_map('strval', $farms->modelKeys()));
        $selectedFarm = in_array($farm, $validFarms, true) ? $farm : '';
        $visibleCases = PlantCase::query()->visibleTo($request->user());
        $earliest = (clone $visibleCases)->min('cases.created_at');
        $dateFilter = $this->dateFilter($request, $earliest);
        $farmReportsFilter = $this->dateFilter($request, $earliest, 'farm_reports_', $dateFilter);
        $pagePeriod = $this->periodParams($dateFilter);
        $farmReportsPeriod = $this->periodParams($farmReportsFilter);
        $farmReportsHasCustomPeriod = $farmReportsPeriod !== $pagePeriod;
        $farmReportsParams = ['farm' => $selectedFarm] + $farmReportsPeriod + $this->reportDateParams($farmReportsFilter);
        $reportParams = ['farm' => $selectedFarm] + $this->reportDateParams($dateFilter);
        $farmReportsOverrides = $farmReportsHasCustomPeriod
            ? $this->periodParams($farmReportsFilter, 'farm_reports_')
            : [];

        // Use only the latest prediction for each saved screening.
        $latestPredictions = Prediction::query()
            ->selectRaw('case_id, MAX(id) as prediction_id')
            ->groupBy('case_id');
        $caseRows = $visibleCases
            ->leftJoinSub($latestPredictions, 'latest', 'latest.case_id', '=', 'cases.id')
            ->leftJoin('predictions', 'predictions.id', '=', 'latest.prediction_id')
            ->select('cases.id', 'cases.farm_profile_id', 'cases.farm_section', 'cases.created_at', 'cases.status', 'cases.review_status', 'predictions.predicted_class', 'predictions.decision_status')
            ->selectRaw(Prediction::outcomeSql().' as outcome');
        if ($selectedFarm === '__unassigned') {
            $caseRows->whereNull('cases.farm_profile_id');
        } elseif ($selectedFarm !== '') {
            $caseRows->where('cases.farm_profile_id', $selectedFarm);
        }

        $records = $this->recordsForPeriod(clone $caseRows, $dateFilter);
        $summary = $this->counts((clone $records)->selectRaw($this->countColumns())->first());
        $metrics = [
            ['label' => 'Recorded screenings', 'value' => $summary['total'], 'hint' => 'All saved results', 'tone' => 'forest', 'href' => route('monitoring', $reportParams)],
            ['label' => 'Healthy screenings', 'value' => $summary['healthy'], 'hint' => 'Preliminary healthy results', 'tone' => 'leaf', 'href' => route('monitoring', $reportParams + ['outcome' => 'healthy'])],
            ['label' => 'Disease indications', 'value' => $summary['disease'], 'hint' => 'Supported disease results', 'tone' => 'soil', 'href' => route('monitoring', $reportParams + ['outcome' => 'disease'])],
            ['label' => 'Inconclusive results', 'value' => $summary['inconclusive'], 'hint' => 'Results needing another look', 'tone' => 'gold', 'href' => route('monitoring', $reportParams + ['outcome' => 'inconclusive'])],
        ];

        $classExpression = "CASE WHEN outcome IN ('inconclusive', 'unavailable') THEN outcome
            WHEN predicted_class = 'bbtv' THEN 'banana_bunchy_top_disease' ELSE predicted_class END";
        $classCounts = (clone $records)->selectRaw($classExpression.' as class_key, COUNT(*) as total')
            ->groupByRaw($classExpression)->pluck('total', 'class_key');
        $classes = collect(['healthy_banana' => 'Healthy Banana'] + self::DISEASES + [
            'inconclusive' => 'Inconclusive result',
            'unavailable' => 'Result unavailable',
        ])->map(fn ($label, $key) => [
            'label' => $label,
            'value' => (int) $classCounts->get($key, 0),
            'tone' => $key === 'healthy_banana' ? 'healthy' : ($key === 'inconclusive' ? 'inconclusive' : ($key === 'unavailable' ? 'unavailable' : 'disease')),
        ])->values()->all();

        $trend = $this->trend((clone $records)->select('created_at', 'outcome')->cursor(), $dateFilter);
        $diseaseFrequency = $this->diseaseFrequency($classCounts, $summary['disease']);

        $statuses = array_replace(array_fill_keys(['open', 'improving', 'unchanged', 'worsening', 'referred', 'closed'], 0),
            (clone $records)->selectRaw('status, COUNT(*) as total')->groupBy('status')
                ->pluck('total', 'status')->map(fn ($count) => (int) $count)->all()
        );
        $pendingReview = (clone $records)->where('review_status', 'pending')->count();

        $farmRecords = $farmReportsHasCustomPeriod ? $this->recordsForPeriod($caseRows, $farmReportsFilter) : clone $records;
        $farmCounts = $farmRecords->selectRaw('farm_profile_id, '.$this->countColumns())
            ->groupBy('farm_profile_id')->get()->keyBy(fn ($row) => $row->farm_profile_id ?? '__unassigned');
        $farmRows = $farms
            ->filter(fn ($farm) => $selectedFarm === '' || (string) $farm->id === $selectedFarm)
            ->map(fn ($farm) => [
                'name' => $farm->farm_name,
                'location' => collect([$farm->municipality, $farm->province])->filter()->implode(', '),
                'href' => route('monitoring', ['farm' => $farm->id] + $farmReportsParams),
            ] + $this->counts($farmCounts->get($farm->id)))->values();
        if ($farmCounts->has('__unassigned') || $selectedFarm === '__unassigned') {
            $farmRows->push([
                'name' => 'Farm not assigned',
                'location' => 'Reports without a linked farm',
                'href' => route('monitoring', ['farm' => '__unassigned'] + $farmReportsParams),
            ] + $this->counts($farmCounts->get('__unassigned')));
        }

        // Block analytics keeps the same latest-prediction and visibility scope as the
        // rest of this report, while retaining registered blocks that have no cases yet.
        $blockCounts = (clone $records)
            ->selectRaw('farm_profile_id, farm_section, '.$this->blockCountColumns())
            ->groupBy('farm_profile_id', 'farm_section')
            ->get();
        $blockAnalytics = $this->blockAnalytics($farms, $blockCounts, $selectedFarm, $reportParams);

        return view('analytics.index', [
            'farms' => $farms,
            'selectedFarm' => $selectedFarm,
            'selectedFarmName' => $selectedFarm === '__unassigned'
                ? 'Farm not assigned'
                : ($farms->firstWhere('id', $selectedFarm)?->farm_name ?? 'All farms'),
            'reportParams' => $reportParams,
            'dateFilter' => $dateFilter,
            'farmReportsFilter' => $farmReportsFilter,
            'farmReportsPeriodLabel' => $farmReportsFilter['label'],
            'farmReportsHasCustomPeriod' => $farmReportsHasCustomPeriod,
            'farmReportsOverrides' => $farmReportsOverrides,
            'pageFilterInputs' => [
                'farm' => $selectedFarm,
                'period' => $dateFilter['period'],
                'day' => $dateFilter['day']->toDateString(),
                'month' => $dateFilter['month'],
                'year' => $dateFilter['year'],
            ],
            'farmReportsMatchPageUrl' => route('analytics', collect($request->query())
                ->reject(fn ($value, $key) => str_starts_with((string) $key, 'farm_reports_'))->all()).'#reports-by-farm',
            'canViewReports' => $request->user()->role === 'farm_owner',
            'analytics' => compact('metrics', 'summary', 'classes', 'trend', 'diseaseFrequency', 'statuses', 'pendingReview', 'farmRows', 'blockAnalytics'),
        ]);
    }

    private function recordsForPeriod(Builder $caseRows, array $filter): QueryBuilder
    {
        if ($filter['start']) {
            $caseRows->recordedBetween($filter['start'], $filter['end']);
        }

        return DB::query()->fromSub($caseRows, 'reports');
    }

    private function reportDateParams(array $filter): array
    {
        return $filter['start'] ? [
            'recorded_from' => $filter['start']->toDateString(),
            'recorded_to' => $filter['end']->toDateString(),
        ] : [];
    }

    private function periodParams(array $filter, string $prefix = ''): array
    {
        $period = $filter['period'];

        return [$prefix.'period' => $period] + match ($period) {
            'day' => [$prefix.'day' => $filter['day']->toDateString()],
            'month' => [$prefix.'month' => $filter['month'], $prefix.'year' => $filter['year']],
            'year' => [$prefix.'year' => $filter['year']],
            default => [],
        };
    }

    private function dateFilter(Request $request, ?string $earliest, string $prefix = '', ?array $fallback = null): array
    {
        $today = CarbonImmutable::today()->locale(app()->getLocale());
        $periods = [
            'all' => 'All time', 'today' => 'Today', 'last_3_months' => 'Last 3 months',
            'day' => 'By day', 'month' => 'By month', 'year' => 'By year',
        ];
        $period = $request->query($prefix.'period');
        if (! is_string($period) || ! isset($periods[$period])) {
            if ($fallback !== null) {
                return $fallback;
            }
            $period = 'all';
        }
        $years = range($today->year, min($today->year, $earliest ? CarbonImmutable::parse($earliest)->year : $today->year));
        $year = $request->query($prefix.'year');
        $year = in_array($year, array_map('strval', $years), true) ? (int) $year : $today->year;
        $month = $request->query($prefix.'month');
        $month = in_array($month, array_map('strval', range(1, 12)), true) ? (int) $month : $today->month;
        $day = $request->query($prefix.'day');
        $day = is_string($day) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $day, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? CarbonImmutable::parse($day)->locale(app()->getLocale())
            : $today;

        $monthStart = $today->setDate($year, $month, 1);
        $yearStart = $monthStart->startOfYear();
        $recentStart = $today->subMonthsNoOverflow(3)->addDay();
        [$start, $end, $label] = match ($period) {
            'today' => [$today, $today, __('Today (:date)', ['date' => $today->isoFormat('ll')])],
            'last_3_months' => [$recentStart, $today, __('Last 3 months (:start – :end)', [
                'start' => $recentStart->isoFormat('ll'), 'end' => $today->isoFormat('ll'),
            ])],
            'day' => [$day, $day, $day->isoFormat('ll')],
            'month' => [$monthStart, $monthStart->endOfMonth()->startOfDay(), $monthStart->isoFormat('MMMM YYYY')],
            'year' => [$yearStart, $yearStart->endOfYear()->startOfDay(), __('Year :year', ['year' => $year])],
            default => [null, null, __('All-time totals')],
        };
        $months = collect(range(1, 12))->mapWithKeys(fn ($number) => [$number => $monthStart->setMonth($number)->isoFormat('MMMM')]);

        return compact('periods', 'period', 'day', 'months', 'month', 'years', 'year', 'start', 'end', 'label');
    }

    private function trend(iterable $records, array $filter): array
    {
        $daily = in_array($filter['period'], ['today', 'day', 'month'], true);
        $format = $daily ? 'Y-m-d' : 'Y-m';
        $buckets = [];
        if ($filter['start']) {
            $start = $daily ? $filter['start'] : $filter['start']->startOfMonth();
            for ($date = $start; $date <= $filter['end']; $date = $daily ? $date->addDay() : $date->addMonth()) {
                $buckets[$date->format($format)] = $this->counts(null);
            }
        }
        foreach ($records as $record) {
            $key = $record->created_at === null ? 'undated' : CarbonImmutable::parse($record->created_at)->format($format);
            $buckets[$key] ??= $this->counts(null);
            $buckets[$key]['total']++;
            $buckets[$key][$record->outcome]++;
        }
        ksort($buckets);

        return collect($buckets)->map(function ($counts, $key) use ($daily) {
            if ($key === 'undated') {
                return ['label' => __('Date unavailable'), 'full_label' => __('Date unavailable')] + $counts;
            }
            $date = CarbonImmutable::parse($daily ? $key : $key.'-01')->locale(app()->getLocale());

            return [
                'label' => $date->isoFormat($daily ? 'MMM D' : 'MMM YYYY'),
                'full_label' => $date->isoFormat($daily ? 'll' : 'MMMM YYYY'),
            ] + $counts;
        })->values()->all();
    }

    private function diseaseFrequency($classCounts, int $total): array
    {
        $ranked = collect(self::DISEASES)->map(function ($label, $key) use ($classCounts, $total) {
            $count = (int) $classCounts->get($key, 0);

            return ['label' => $label, 'count' => $count, 'share' => $total ? round(100 * $count / $total, 1) : 0];
        })->sortByDesc('count')->values();
        $positive = $ranked->where('count', '>', 0);
        $most = $positive->where('count', $positive->max('count'))->values();
        $least = $ranked->where('count', $ranked->min('count'))->values();
        $lowestPositive = $positive->min('count');
        $leastReported = $lowestPositive < $positive->max('count')
            ? $positive->where('count', $lowestPositive)->values()
            : collect();

        return compact('ranked', 'most', 'least', 'leastReported', 'total');
    }

    private function countColumns(): string
    {
        return "COUNT(*) as total,
            SUM(CASE WHEN outcome = 'healthy' THEN 1 ELSE 0 END) as healthy,
            SUM(CASE WHEN outcome = 'disease' THEN 1 ELSE 0 END) as disease,
            SUM(CASE WHEN outcome = 'inconclusive' THEN 1 ELSE 0 END) as inconclusive,
            SUM(CASE WHEN outcome = 'unavailable' THEN 1 ELSE 0 END) as unavailable";
    }

    private function counts(?object $row): array
    {
        return collect(['total', 'healthy', 'disease', 'inconclusive', 'unavailable'])
            ->mapWithKeys(fn ($key) => [$key => (int) ($row?->{$key} ?? 0)])->all();
    }

    private function blockCountColumns(): string
    {
        return $this->countColumns().",
            SUM(CASE WHEN outcome = 'disease' AND predicted_class = 'black_sigatoka' THEN 1 ELSE 0 END) as black_sigatoka,
            SUM(CASE WHEN outcome = 'disease' AND predicted_class = 'fusarium_wilt' THEN 1 ELSE 0 END) as fusarium_wilt,
            SUM(CASE WHEN outcome = 'disease' AND predicted_class IN ('banana_bunchy_top_disease', 'bbtv') THEN 1 ELSE 0 END) as banana_bunchy_top_disease";
    }

    private function blockAnalytics($farms, $blockCounts, string $selectedFarm, array $reportParams)
    {
        $diseaseLabels = self::DISEASES;

        $countsByFarm = $blockCounts->groupBy('farm_profile_id');

        return $farms
            ->filter(fn (FarmProfile $farm) => $selectedFarm === '' || (string) $farm->id === $selectedFarm)
            ->map(function (FarmProfile $farm) use ($countsByFarm, $diseaseLabels, $reportParams) {
                $reported = [];
                foreach ($countsByFarm->get($farm->id, collect()) as $row) {
                    $key = Str::lower(trim((string) $row->farm_section));
                    $key = $key === '' ? '__unassigned' : $key;
                    $reported[$key] = $this->mergeBlockCounts($reported[$key] ?? [], $row);
                }

                $blocks = $farm->sections->map(function ($section) use (&$reported, $farm, $diseaseLabels, $reportParams) {
                    $key = Str::lower(trim($section->name));
                    $counts = $reported[$key] ?? $this->emptyBlockCounts();
                    unset($reported[$key]);

                    return $this->blockRow($farm->id, $section->name, $section->name, $counts, $diseaseLabels, $reportParams);
                });

                // Preserve named legacy blocks in the report instead of silently
                // dropping historical screenings that predate block registration.
                foreach ($reported as $key => $counts) {
                    if ($key === '__unassigned') {
                        continue;
                    }
                    $blocks->push($this->blockRow($farm->id, $counts['name'], $counts['name'], $counts, $diseaseLabels, $reportParams));
                }
                if (isset($reported['__unassigned'])) {
                    $blocks->push($this->blockRow($farm->id, 'Unassigned Block', '__unassigned', $reported['__unassigned'], $diseaseLabels, $reportParams));
                }

                $maxDisease = $blocks->max('disease') ?? 0;
                $hotspotBlocks = $maxDisease > 0
                    ? $blocks->where('disease', $maxDisease)->pluck('name')->values()->all()
                    : [];
                $hotspotDiseases = $maxDisease > 0
                    ? $blocks->where('disease', $maxDisease)->flatMap(fn (array $block) => $block['dominant_diseases'])->unique()->values()->all()
                    : [];

                return [
                    'id' => $farm->id,
                    'name' => $farm->farm_name,
                    'location' => collect([$farm->municipality, $farm->province])->filter()->implode(', '),
                    'chart_id' => 'block-disease-chart-'.$farm->id,
                    'chart_max' => max(1, $maxDisease),
                    'blocks' => $blocks->values(),
                    'hotspot' => [
                        'has_disease' => $maxDisease > 0,
                        'count' => $maxDisease,
                        'blocks' => $hotspotBlocks,
                        'diseases' => $hotspotDiseases,
                    ],
                ];
            })->values();
    }

    private function mergeBlockCounts(array $current, object $row): array
    {
        $counts = $current ?: $this->emptyBlockCounts();
        $counts['name'] ??= trim((string) $row->farm_section);
        foreach (array_keys($this->emptyBlockCounts()) as $key) {
            if ($key !== 'name') {
                $counts[$key] += (int) ($row->{$key} ?? 0);
            }
        }

        return $counts;
    }

    private function emptyBlockCounts(): array
    {
        return array_fill_keys([
            'total', 'disease', 'healthy', 'inconclusive', 'unavailable',
            'black_sigatoka', 'fusarium_wilt', 'banana_bunchy_top_disease',
        ], 0);
    }

    private function blockRow(int $farmId, string $name, string $query, array $counts, array $diseaseLabels, array $reportParams): array
    {
        $diseaseCounts = collect($diseaseLabels)
            ->mapWithKeys(fn ($label, $key) => [$key => (int) $counts[$key]])
            ->all();
        $highestDiseaseCount = max($diseaseCounts);
        $dominantDiseases = $highestDiseaseCount > 0
            ? collect($diseaseCounts)->filter(fn ($count) => $count === $highestDiseaseCount)
                ->keys()->map(fn ($key) => $diseaseLabels[$key])->values()->all()
            : [];

        return [
            'name' => $name,
            'href' => route('monitoring', ['farm' => $farmId, 'block' => $query] + $reportParams),
            'dominant_disease' => $dominantDiseases ? implode(', ', $dominantDiseases) : 'None',
            'dominant_diseases' => $dominantDiseases,
            'disease_counts' => $diseaseCounts,
        ] + $counts;
    }
}
