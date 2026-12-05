<?php

namespace Database\Seeders;

use App\Models\FarmProfile;
use App\Models\User;
use App\Services\FarmStructureGenerator;
use Illuminate\Database\Seeder;

class BeneficiaryFarmSeeder extends Seeder
{
    private const AREAS = [
        [
            'farm_name' => 'Tulugan',
            'barangay' => 'Tulugan',
            'municipality' => 'Padada',
            'prefix' => 'TP',
            'primary_varieties' => 'Lakatan, Latondan, Cardava',
            'legacy' => [
                'farm_name' => 'Tundan',
                'barangay' => 'Tologan',
                'municipality' => 'Padada',
            ],
        ],
        [
            'farm_name' => 'Tanwalang',
            'barangay' => 'Tanwalang',
            'municipality' => 'Padada',
            'prefix' => 'TWP',
            'primary_varieties' => 'Cardava',
            'legacy' => [
                'farm_name' => 'Cardava',
                'barangay' => null,
                'municipality' => 'Bansalan',
            ],
        ],
        [
            'farm_name' => 'Katipunan',
            'barangay' => 'Katipunan',
            'municipality' => 'Padada',
            'prefix' => 'KP',
            'primary_varieties' => 'Lakatan (Binangay)',
            'legacy' => [
                'farm_name' => 'Binangay',
                'barangay' => null,
                'municipality' => 'Matanao',
            ],
        ],
    ];

    public function run(): void
    {
        $generator = app(FarmStructureGenerator::class);
        $ownerId = User::query()
            ->where('role', 'farm_owner')
            ->whereNull('archived_at')
            ->orderBy('id')
            ->value('id');

        foreach (self::AREAS as $area) {
            $identity = [
                'farm_name' => $area['farm_name'],
                'barangay' => $area['barangay'],
                'municipality' => $area['municipality'],
                'province' => 'Davao del Sur',
            ];
            $attributes = [
                'primary_varieties' => $area['primary_varieties'],
                'notification_preferences' => [
                    'case_updates' => true,
                    'referral_alerts' => true,
                    'weekly_summary' => false,
                ],
                'managed_by' => $ownerId,
            ];

            // Match the current identity first. When upgrading the prior local
            // seed data, reuse the old row so linked screening cases keep their
            // original farm_profile_id instead of being orphaned or duplicated.
            $farm = FarmProfile::query()->where($identity)->first()
                ?? FarmProfile::query()->where($area['legacy'] + ['province' => 'Davao del Sur'])->first();

            if ($farm) {
                $farm->update($identity + $attributes);
            } else {
                $farm = FarmProfile::updateOrCreate($identity, $attributes);
            }

            $generator->generate($farm, $area['prefix'], 5, 15, 1001);
        }
    }
}
