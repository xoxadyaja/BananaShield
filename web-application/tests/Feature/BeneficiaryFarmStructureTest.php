<?php

namespace Tests\Feature;

use App\Models\FarmProfile;
use App\Models\FarmSection;
use App\Models\PlantCase;
use App\Models\User;
use App\Services\FarmStructureGenerator;
use App\Services\MockPredictionService;
use Database\Seeders\BeneficiaryFarmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeneficiaryFarmStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_beneficiary_seeder_creates_three_idempotent_farm_areas_with_sequential_codenames(): void
    {
        $seeder = app(BeneficiaryFarmSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('farm_profiles', 3);
        $this->assertDatabaseCount('farm_sections', 15);

        foreach ([
            ['Tulugan', 'Tulugan', 'Lakatan, Latondan, Cardava', 'TP'],
            ['Tanwalang', 'Tanwalang', 'Cardava', 'TWP'],
            ['Katipunan', 'Katipunan', 'Lakatan (Binangay)', 'KP'],
        ] as [$name, $barangay, $varieties, $prefix]) {
            $farm = FarmProfile::query()
                ->where('farm_name', $name)
                ->where('barangay', $barangay)
                ->where('municipality', 'Padada')
                ->firstOrFail();
            $this->assertSame($varieties, $farm->primary_varieties);
            $this->assertSame(5, $farm->sections()->count());

            foreach (range(0, 4) as $index) {
                $letter = chr(ord('A') + $index);
                $start = 1001 + ($index * 15);
                $block = $farm->sections()->where('name', "Block {$letter}")->firstOrFail();

                $this->assertCount(15, $block->plant_codenames);
                $this->assertSame(sprintf('%s%04d%s', $prefix, $start, $letter), $block->plant_codenames[0]);
                $this->assertSame(sprintf('%s%04d%s', $prefix, $start + 14, $letter), $block->plant_codenames[14]);
            }
        }
    }

    public function test_beneficiary_seeder_updates_legacy_placeholder_in_place_and_preserves_its_cases(): void
    {
        $monitor = User::factory()->create(['role' => 'monitoring_personnel', 'status' => 'active']);
        $placeholder = FarmProfile::create([
            'farm_name' => 'Tundan', 'barangay' => 'Tologan', 'municipality' => 'Padada',
            'province' => 'Davao del Sur', 'primary_varieties' => 'Tundan',
        ]);
        $case = PlantCase::create([
            'case_number' => 'BS-PLACEHOLDER-FARM', 'submitted_by' => $monitor->id,
            'farm_profile_id' => $placeholder->id, 'screening_path' => 'auto_detected',
            'observed_at' => now()->toDateString(), 'status' => 'open', 'review_status' => 'pending',
        ]);

        app(BeneficiaryFarmSeeder::class)->run();

        $updated = FarmProfile::query()->where('farm_name', 'Tulugan')->where('barangay', 'Tulugan')->firstOrFail();
        $this->assertSame($placeholder->id, $updated->id);
        $this->assertSame('Lakatan, Latondan, Cardava', $updated->primary_varieties);
        $this->assertDatabaseHas('cases', ['id' => $case->id, 'farm_profile_id' => $updated->id]);
        $this->assertDatabaseCount('farm_profiles', 3);
    }

    public function test_farm_owner_can_generate_five_or_ten_blocks_without_removing_blocks_with_cases(): void
    {
        $owner = User::factory()->create(['role' => 'farm_owner', 'status' => 'active']);
        $monitor = User::factory()->create(['role' => 'monitoring_personnel', 'status' => 'active']);
        $farm = FarmProfile::create([
            'farm_name' => 'Generator Farm', 'municipality' => 'Padada',
            'province' => 'Davao del Sur', 'managed_by' => $owner->id,
        ]);
        $legacy = FarmSection::create([
            'farm_profile_id' => $farm->id, 'name' => 'Legacy Block', 'active' => true,
            'plant_codenames' => ['LG1001L'],
        ]);
        PlantCase::create([
            'case_number' => 'BS-LEGACY-BLOCK', 'submitted_by' => $monitor->id,
            'farm_profile_id' => $farm->id, 'farm_section' => $legacy->name,
            'tree_codename' => 'LG1001L', 'screening_path' => 'auto_detected',
            'observed_at' => now()->toDateString(), 'status' => 'open', 'review_status' => 'pending',
        ]);

        $this->actingAs($owner)->post("/farm-settings/farms/{$farm->id}/generate-structure", [
            'location_prefix' => 'TP', 'block_count' => 5,
            'plants_per_block' => 15, 'starting_sequence' => 1001,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('farm_sections', ['id' => $legacy->id, 'name' => 'Legacy Block']);
        $this->assertDatabaseHas('cases', ['farm_section' => 'Legacy Block', 'tree_codename' => 'LG1001L']);
        $this->assertSame(['TP1001A', 'TP1002A'], array_slice(
            FarmSection::query()->where('farm_profile_id', $farm->id)->where('name', 'Block A')->firstOrFail()->plant_codenames,
            0,
            2,
        ));

        $this->post("/farm-settings/farms/{$farm->id}/generate-structure", [
            'location_prefix' => 'BN', 'block_count' => 10,
            'plants_per_block' => 15, 'starting_sequence' => 2001,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(11, $farm->sections()->count());
        $blockJ = FarmSection::query()->where('farm_profile_id', $farm->id)->where('name', 'Block J')->firstOrFail();
        $this->assertSame('BN2136J', $blockJ->plant_codenames[0]);
        $this->assertSame('BN2150J', $blockJ->plant_codenames[14]);
    }

    public function test_generated_codename_can_be_used_for_screening_and_block_analytics(): void
    {
        config(['services.bananashield.mode' => 'mock']);
        $owner = User::factory()->create(['role' => 'farm_owner', 'status' => 'active']);
        $monitor = User::factory()->create(['role' => 'monitoring_personnel', 'status' => 'active']);
        $farm = FarmProfile::create([
            'farm_name' => 'Tulugan', 'barangay' => 'Tulugan', 'municipality' => 'Padada',
            'province' => 'Davao del Sur', 'managed_by' => $owner->id,
        ]);
        app(FarmStructureGenerator::class)->generate($farm, 'TP');
        $block = $farm->sections()->where('name', 'Block A')->firstOrFail();

        $this->mock(MockPredictionService::class, function ($mock) {
            $mock->shouldReceive('predict')->once()->andReturn([
                'success' => true, 'screening_path' => 'auto_detected', 'view_type' => 'auto_detected',
                'predicted_class' => 'black_sigatoka', 'display_label' => 'Black Sigatoka',
                'decision_status' => 'conclusive', 'confidence' => 0.87, 'confidence_threshold' => 0.75,
                'architecture' => 'EfficientNet-B0 test integration', 'model_version' => 'test-v1',
                'inference_time_ms' => 120, 'quality_status' => 'accepted', 'quality_flags' => [],
                'message' => 'Deterministic test screening result.', 'disclaimer' => 'Preliminary visual-screening result only.',
            ]);
        });

        $this->actingAs($monitor)->post('/screenings', [
            'image' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
                'plant.png',
                file_get_contents(public_path('images/dashboard-banana-tree.png')),
            ),
            'observed_at' => '2026-12-04', 'farm_profile_id' => $farm->id,
            'farm_section_id' => $block->id, 'tree_codename' => 'TP1001A',
        ])->assertOk()->assertSee('Screening complete and case saved');

        $this->assertDatabaseHas('cases', [
            'farm_profile_id' => $farm->id, 'farm_section' => 'Block A', 'tree_codename' => 'TP1001A',
        ]);
        $analytics = $this->actingAs($owner)->get('/analytics?farm='.$farm->id)->assertOk()->viewData('analytics');
        $blockAnalytics = $analytics['blockAnalytics']->sole()['blocks']->firstWhere('name', 'Block A');
        $this->assertSame(1, $blockAnalytics['total']);
        $this->assertSame(1, $blockAnalytics['black_sigatoka']);
    }
}
