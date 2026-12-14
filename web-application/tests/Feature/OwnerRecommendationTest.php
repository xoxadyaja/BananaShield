<?php

namespace Tests\Feature;

use App\Models\PlantCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'status' => 'active', 'role' => $role, 'preferred_language' => 'en',
        ]);
    }

    private function report(): PlantCase
    {
        return PlantCase::create([
            'case_number' => 'CASE-RECOMMENDATION-001',
            'submitted_by' => $this->user('monitoring_personnel')->id,
            'screening_path' => 'leaf',
            'observed_at' => '2026-12-14',
            'status' => 'open',
        ]);
    }

    public function test_recommendations_are_attributed_audited_and_independent_of_reviews_and_predictions(): void
    {
        $this->freezeSecond();
        $case = $this->report();
        $owner = $this->user('farm_owner', ['name' => 'First Owner']);
        $editor = $this->user('farm_owner', ['name' => 'Second Owner']);
        $image = $case->images()->create([
            'view_type' => 'whole_leaf', 'image_type' => 'original', 'storage_disk' => 'local',
            'storage_path' => 'tests/recommendation.png', 'original_filename' => 'recommendation.png',
            'mime_type' => 'image/png', 'file_size' => 100, 'width' => 300, 'height' => 300,
            'image_quality_status' => 'accepted', 'metadata_removed' => true, 'uploaded_at' => now(),
        ]);
        $prediction = $case->predictions()->create([
            'image_id' => $image->id, 'predicted_class' => 'black_sigatoka', 'display_label' => 'Black Sigatoka',
            'confidence' => 0.89, 'decision_status' => 'conclusive', 'quality_status' => 'accepted',
            'quality_flags' => [], 'result_message' => 'Preliminary result.', 'disclaimer' => 'Screening only.',
        ])->refresh();
        $url = route('cases.recommendation.update', $case);
        $reportUrl = route('cases.show', $case);

        $this->actingAs($owner)->get($reportUrl)->assertOk()
            ->assertSee('No owner recommendation added yet.')->assertSee('Save recommendation');
        $this->patch($url, [
            'owner_recommendation' => "  <script>alert(1)</script>\nRecord field observations.  ",
            'owner_recommendation_by' => $editor->id,
            'review_status' => 'closed',
        ])->assertRedirect($reportUrl)->assertSessionHas('success', 'Owner recommendation saved.');
        $case->refresh();
        $this->assertSame($owner->id, $case->owner_recommendation_by);
        $this->assertTrue($case->owner_recommendation_updated_at->equalTo(now()));
        $this->assertSame('pending', $case->review_status);
        $this->get($reportUrl)->assertOk()
            ->assertSee("<script>alert(1)</script>\nRecord field observations.")
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Last saved by First Owner')->assertSee(now()->format('Y-m-d H:i'))
            ->assertSee('Update recommendation');

        $this->post(route('cases.review', $case), [
            'review_status' => 'reviewed', 'review_notes' => 'Review note.',
            'owner_recommendation' => 'Ignore this extra field.',
        ])->assertRedirect();
        $this->assertSame("<script>alert(1)</script>\nRecord field observations.", $case->fresh()->owner_recommendation);

        $this->travel(1)->minute();
        $this->actingAs($editor)->patch($url, ['owner_recommendation' => 'Updated field instruction.'])
            ->assertRedirect($reportUrl);
        $case->refresh();
        $this->assertSame('Updated field instruction.', $case->owner_recommendation);
        $this->assertSame($editor->id, $case->owner_recommendation_by);
        $this->assertTrue($case->owner_recommendation_updated_at->equalTo(now()));
        $this->assertSame('reviewed', $case->review_status);
        $this->assertSame('Review note.', $case->review_notes);
        $this->assertSame($owner->id, $case->reviewed_by);
        $this->assertSame($prediction->getAttributes(), $prediction->fresh()->getAttributes());
        foreach ([$owner, $editor] as $author) {
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'case.owner_recommendation_saved', 'entity_type' => PlantCase::class,
                'entity_id' => $case->id, 'user_id' => $author->id,
            ]);
        }
    }

    public function test_recommendations_are_read_only_for_personnel_and_administrators(): void
    {
        $case = $this->report();
        $owner = $this->user('farm_owner');
        $url = route('cases.recommendation.update', $case);
        $this->patch($url, ['owner_recommendation' => 'Guest edit'])->assertRedirect(route('login'));
        $this->actingAs($owner)->patch($url, ['owner_recommendation' => 'Saved field instruction.'])->assertRedirect();

        foreach (['monitoring_personnel', 'system_administrator'] as $role) {
            $this->actingAs($this->user($role))->get(route('cases.show', $case))->assertOk()
                ->assertSee('Saved field instruction.')
                ->assertDontSee('name="owner_recommendation"', false);
            $this->patch($url, ['owner_recommendation' => 'Unauthorized edit'])->assertForbidden();
        }
        $this->assertSame('Saved field instruction.', $case->fresh()->owner_recommendation);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_invalid_recommendations_show_inline_errors_without_saving(): void
    {
        $case = $this->report();
        $reportUrl = route('cases.show', $case);
        $this->actingAs($this->user('farm_owner'));
        foreach ([
            ['', 'Enter an owner recommendation.'],
            [" \t\n ", 'Enter an owner recommendation.'],
            [str_repeat('a', 1501), 'Use 1,500 characters or fewer.'],
            [['Invalid'], 'The owner recommendation must be text.'],
        ] as [$text, $error]) {
            $this->from($reportUrl)->patch(route('cases.recommendation.update', $case), ['owner_recommendation' => $text])
                ->assertRedirect($reportUrl)->assertSessionHasErrorsIn('recommendation', ['owner_recommendation' => $error]);
            $this->get($reportUrl)->assertOk()->assertSee('id="recommendation-error"', false)->assertSee($error);
        }
        $this->assertNull($case->fresh()->owner_recommendation);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_recommendation_labels_render_in_each_supported_locale(): void
    {
        $case = $this->report();
        foreach ([
            'en' => ['Owner recommendation', 'No owner recommendation added yet.', 'Save recommendation'],
            'tl' => ['Rekomendasyon ng may-ari', 'Wala pang rekomendasyon ang may-ari.', 'I-save ang rekomendasyon'],
            'ceb' => ['Rekomendasyon sa tag-iya', 'Wala pay rekomendasyon ang tag-iya.', 'I-save ang rekomendasyon'],
        ] as $locale => $labels) {
            $owner = $this->user('farm_owner', ['preferred_language' => $locale, 'text_size' => 'large']);
            $this->actingAs($owner)->get(route('cases.show', $case))->assertOk()
                ->assertSee('lang="'.$locale.'" class="text-size-large"', false)
                ->assertSeeInOrder($labels);
        }
    }
}
