<?php

namespace Database\Seeders;

use App\Models\ModelVersion;
use Illuminate\Database\Seeder;

class ModelVersionSeeder extends Seeder
{
    public function run(): void
    {
        // This deployment contains one shared model. Retire every previously
        // active registry entry before activating the installed v2 artifact.
        ModelVersion::where('active', true)->update(['active' => false]);

        ModelVersion::updateOrCreate(['version_name' => 'efficientnet-b0-v2-20261129'], [
            'screening_path' => 'all',
            'architecture' => 'EfficientNet-B0',
            'confidence_threshold' => 0.75,
            'metrics_summary' => [
                'test_accuracy' => 0.975,
                'test_balanced_accuracy' => 0.975,
                'test_macro_f1' => 0.9749,
                'test_weighted_f1' => 0.9749,
                'test_sample_count' => 400,
            ],
            'model_size' => '31.9 MB',
            'inference_summary' => 'BananaShield v2 EfficientNet-B0. Stage 2 checkpoint selected by minimum validation loss; evaluated on 400 held-out images (100 per class). Artifact order: BBTD, Black Sigatoka, Fusarium Wilt Race 1, Healthy. The 0.75 threshold is retained from the prior configuration and requires field calibration before operational use.',
            'active' => true,
        ]);
    }
}
