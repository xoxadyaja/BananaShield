<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\CaseImage;
use App\Models\DiseaseClass;
use App\Models\PlantCase;
use App\Models\Prediction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseAdvisoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_report_shows_the_advisory_saved_with_its_screening_result(): void
    {
        $monitor = User::factory()->create(['role' => 'monitoring_personnel', 'status' => 'active']);
        $disease = DiseaseClass::create([
            'technical_name' => 'black_sigatoka',
            'display_name' => 'Black Sigatoka',
            'screening_path' => 'all',
            'description' => 'Historic advisory summary.',
            'active' => true,
        ]);
        $savedAdvisory = Advisory::create([
            'disease_id' => $disease->id,
            'language' => 'en',
            'version_label' => 'v1',
            'visible_signs' => 'Saved visible sign',
            'prevention' => 'Saved prevention practice',
            'containment_reminders' => 'Saved containment reminder',
            'general_guidance' => 'Saved general guidance',
            'consultation_guidance' => 'Saved consultation guidance',
            'active' => false,
        ]);
        Advisory::create([
            'disease_id' => $disease->id,
            'language' => 'en',
            'version_label' => 'v2',
            'visible_signs' => 'Newer visible sign',
            'prevention' => 'Newer prevention practice',
            'containment_reminders' => 'Newer containment reminder',
            'general_guidance' => 'Newer general guidance',
            'consultation_guidance' => 'Newer consultation guidance',
            'active' => true,
        ]);
        $case = PlantCase::create([
            'case_number' => 'CASE-ADVISORY-001',
            'submitted_by' => $monitor->id,
            'screening_path' => 'leaf',
            'observed_at' => now()->toDateString(),
            'status' => 'open',
        ]);
        $image = CaseImage::create([
            'case_id' => $case->id,
            'view_type' => 'whole_leaf',
            'image_type' => 'original',
            'storage_disk' => 'local',
            'storage_path' => 'tests/advisory.png',
            'original_filename' => 'advisory.png',
            'mime_type' => 'image/png',
            'file_size' => 100,
            'width' => 300,
            'height' => 300,
            'image_quality_status' => 'accepted',
            'metadata_removed' => true,
            'uploaded_at' => now(),
        ]);
        Prediction::create([
            'case_id' => $case->id,
            'image_id' => $image->id,
            'advisory_id' => $savedAdvisory->id,
            'predicted_class' => 'black_sigatoka',
            'display_label' => 'Black Sigatoka',
            'confidence' => 0.89,
            'decision_status' => 'conclusive',
            'quality_status' => 'accepted',
            'quality_flags' => [],
            'result_message' => 'Preliminary screening result.',
            'disclaimer' => 'Preliminary result only.',
        ]);

        $this->actingAs($monitor)->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee('Corresponding advisory information')
            ->assertSee('Advisory saved with this screening')
            ->assertSee('v1')
            ->assertSee('Saved visible sign')
            ->assertSee('Saved general guidance')
            ->assertSee('Saved prevention practice')
            ->assertSee('Saved containment reminder')
            ->assertSee('Saved consultation guidance')
            ->assertDontSee('Newer general guidance');
    }
}
