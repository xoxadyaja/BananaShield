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
            'farm_name' => 'Tundan',
            'barangay' => 'Tologan',
            'municipality' => 'Padada',
            'prefix' => 'TP',
        ],
        [
            'farm_name' => 'Cardava',
            'barangay' => null,
            'municipality' => 'Bansalan',
            'prefix' => 'BN',
        ],
        [
            'farm_name' => 'Binangay',
            'barangay' => null,
            'municipality' => 'Matanao',
            'prefix' => 'MT',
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
            $farm = FarmProfile::updateOrCreate([
                'farm_name' => $area['farm_name'],
                'municipality' => $area['municipality'],
                'province' => 'Davao del Sur',
            ], [
                'barangay' => $area['barangay'],
                'primary_varieties' => $area['farm_name'],
                'notification_preferences' => [
                    'case_updates' => true,
                    'referral_alerts' => true,
                    'weekly_summary' => false,
                ],
                'managed_by' => $ownerId,
            ]);

            $generator->generate($farm, $area['prefix'], 5, 15, 1001);
        }
    }
}
