<?php

namespace Tests\Feature;

use App\Models\FarmProfile;
use App\Models\PlantCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsFilterAndDiseaseTrendsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['status' => 'active', 'role' => $role, 'preferred_language' => 'en']);
    }

    private function report(User $reporter, FarmProfile $farm, string $timestamp, string $class, string $decision = 'conclusive'): PlantCase
    {
        $case = PlantCase::create([
            'case_number' => fake()->unique()->numerify('ANALYTICS-######'),
            'submitted_by' => $reporter->id, 'farm_profile_id' => $farm->id, 'farm_section' => 'Block A',
            'screening_path' => 'auto_detected', 'observed_at' => '2024-01-01', 'created_at' => $timestamp,
        ]);
        $image = $case->images()->create([
            'view_type' => 'auto_detected', 'image_type' => 'original', 'storage_disk' => 'local',
            'storage_path' => 'tests/screening.png', 'original_filename' => 'screening.png', 'mime_type' => 'image/png',
            'file_size' => 100, 'width' => 300, 'height' => 300, 'image_quality_status' => 'accepted', 'uploaded_at' => now(),
        ]);
        $case->predictions()->create([
            'image_id' => $image->id, 'predicted_class' => $class, 'display_label' => $class,
            'confidence' => 0.89, 'decision_status' => $decision, 'quality_status' => 'accepted',
            'quality_flags' => [], 'result_message' => 'Preliminary screening.', 'disclaimer' => 'Preliminary result only.',
        ]);

        return $case;
    }

    public function test_every_period_filters_all_metrics_by_recorded_at_and_farm(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(12, 0));
        $owner = $this->user('farm_owner');
        $reporter = $this->user('monitoring_personnel');
        $farm = FarmProfile::create(['farm_name' => 'Selected Farm']);
        $other = FarmProfile::create(['farm_name' => 'Other Farm']);
        $this->report($reporter, $farm, '2026-12-14 00:00:00', 'black_sigatoka');
        $this->report($reporter, $farm, '2026-12-14 23:59:59', 'healthy_banana');
        $this->report($reporter, $farm, '2026-12-13 23:59:59', 'black_sigatoka', 'inconclusive');
        $this->report($reporter, $farm, '2026-12-15 00:00:00', 'bbtv');
        $this->report($reporter, $farm, '2026-09-15 00:00:00', 'fusarium_wilt');
        $this->report($reporter, $farm, '2026-09-14 23:59:59', 'fusarium_wilt');
        $this->report($reporter, $farm, '2025-02-28 23:59:59', 'black_sigatoka');
        $this->report($reporter, $other, '2026-12-14 09:00:00', 'fusarium_wilt');
        $this->actingAs($owner);

        foreach ([
            ['all', [], [7, 1, 5, 1]],
            ['today', [], [2, 1, 1, 0]],
            ['day', ['day' => '2026-12-13'], [1, 0, 0, 1]],
            ['month', ['month' => 2, 'year' => 2025], [1, 0, 1, 0]],
            ['year', ['year' => 2026], [6, 1, 4, 1]],
            ['last_3_months', [], [4, 1, 2, 1]],
        ] as [$period, $input, $totals]) {
            $url = route('analytics', ['farm' => $farm->id, 'period' => $period] + $input);
            $response = $this->get($url)->assertOk()->assertViewHas('selectedFarm', (string) $farm->id);
            $analytics = $response->viewData('analytics');
            $this->assertSame($totals, array_column($analytics['metrics'], 'value'), $period);
            $this->assertSame($totals[0], array_sum(array_column($analytics['trend'], 'total')), $period);
            $this->assertSame($totals[0], array_sum(array_column($analytics['classes'], 'value')), $period);
            $this->assertSame($totals[2], $analytics['diseaseFrequency']['ranked']->sum('count'), $period);
            $this->assertSame($totals[0], $analytics['farmRows']->sum('total'), $period);
            $this->assertSame($totals[0], $analytics['blockAnalytics']->first()['blocks']->sum('total'), $period);
            $this->assertSame($totals[0], array_sum($analytics['statuses']), $period);
            $this->get($analytics['metrics'][0]['href'])->assertOk()
                ->assertViewHas('cases', fn ($cases) => $cases->total() === $totals[0]);
        }
        $this->get('/analytics?farm=all&period=today')->assertOk()->assertViewHas('selectedFarm', '')
            ->assertViewHas('analytics', fn ($analytics) => $analytics['summary']['total'] === 3);
    }

    public function test_disease_ranking_handles_ties_zeroes_and_excluded_outcomes(): void
    {
        $reporter = $this->user('monitoring_personnel');
        $farm = FarmProfile::create(['farm_name' => 'Ranking Farm']);
        foreach ([
            ['2026-10-01', 'black_sigatoka'], ['2026-10-01', 'black_sigatoka'],
            ['2026-10-02', 'fusarium_wilt'], ['2026-10-02', 'fusarium_wilt'],
            ['2026-10-02', 'bbtv'], ['2026-10-03', 'healthy_banana'],
        ] as [$date, $class]) {
            $this->report($reporter, $farm, $date.' 12:00:00', $class);
        }
        $this->report($reporter, $farm, '2026-10-03 12:00:00', 'black_sigatoka', 'inconclusive');
        $this->actingAs($this->user('farm_owner'));

        $all = $this->get('/analytics')->assertOk()->assertSee('Tie')->viewData('analytics')['diseaseFrequency'];
        $this->assertSame(['Black Sigatoka', 'Fusarium Wilt', 'Banana Bunchy Top Disease'], $all['ranked']->pluck('label')->all());
        $this->assertSame([2, 2, 1], $all['ranked']->pluck('count')->all());
        $this->assertSame([40.0, 40.0, 20.0], $all['ranked']->pluck('share')->all());
        $this->assertCount(2, $all['most']);
        $this->assertSame('Banana Bunchy Top Disease', $all['least']->sole()['label']);

        $spread = $this->get('/analytics?period=day&day=2026-10-02')->assertOk()
            ->assertSee('Lowest non-zero count')->viewData('analytics')['diseaseFrequency'];
        $this->assertSame('Black Sigatoka', $spread['least']->sole()['label']);
        $this->assertSame('Banana Bunchy Top Disease', $spread['leastReported']->sole()['label']);

        $single = $this->get('/analytics?period=day&day=2026-10-01')->assertOk()
            ->assertSee('0 cases')->viewData('analytics')['diseaseFrequency'];
        $this->assertSame('Black Sigatoka', $single['most']->sole()['label']);
        $this->assertSame([0, 0], $single['least']->pluck('count')->all());
        $this->assertTrue($single['leastReported']->isEmpty());

        $empty = $this->get('/analytics?period=day&day=2026-10-03')->assertOk()
            ->assertSee('No disease indications in this period.')->viewData('analytics')['diseaseFrequency'];
        $this->assertTrue($empty['most']->isEmpty());
        $this->assertSame([0, 0, 0], $empty['ranked']->pluck('count')->all());
    }

    public function test_invalid_filters_fall_back_and_admin_analytics_access_is_read_only(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(12, 0));
        $this->get('/analytics')->assertRedirect(route('login'));
        $this->actingAs($this->user('monitoring_personnel'))->get('/analytics')->assertForbidden();
        $this->actingAs($this->user('system_administrator'))->get('/analytics?period[]=day&farm[]=1')->assertOk()
            ->assertViewHas('selectedFarm', '')
            ->assertViewHas('dateFilter', fn ($filter) => $filter['period'] === 'all')
            ->assertDontSee(route('monitoring', ['farm' => '']), false);
        $this->get('/analytics?period=day&day=2026-02-30')->assertOk()
            ->assertViewHas('dateFilter', fn ($filter) => $filter['day']->toDateString() === '2026-12-14');
        $this->get('/analytics?period=month&month=13&year=abc')->assertOk()
            ->assertViewHas('dateFilter', fn ($filter) => $filter['month'] === 12 && $filter['year'] === 2026);
        $this->get('/monitoring')->assertForbidden();
    }

    public function test_period_and_disease_frequency_labels_render_in_each_language(): void
    {
        foreach ([
            'en' => ['Period', 'Last 3 months', 'Most reported disease', 'Least reported disease'],
            'tl' => ['Saklaw ng petsa', 'Huling 3 buwan', 'Pinakamadalas iulat na sakit', 'Pinakakaunting ulat ng sakit'],
            'ceb' => ['Sakop sa petsa', 'Miaging 3 ka bulan', 'Sakit nga labing daghag report', 'Sakit nga labing gamayg report'],
        ] as $locale => $labels) {
            $this->actingAs($this->user('farm_owner', ['preferred_language' => $locale, 'text_size' => 'large']))
                ->get('/analytics?period=month')->assertOk()->assertSeeInOrder($labels)
                ->assertSee('lang="'.$locale.'" class="text-size-large"', false);
        }
    }
}
