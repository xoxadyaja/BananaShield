<?php

namespace App\Services;

use App\Models\FarmProfile;
use App\Models\FarmSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FarmStructureGenerator
{
    /**
     * Create or refresh the requested standard blocks without removing any
     * existing block. This deliberately preserves blocks referenced by cases.
     */
    public function generate(
        FarmProfile $farm,
        string $prefix,
        int $blockCount = 5,
        int $plantsPerBlock = 15,
        int $startingSequence = 1001,
    ): Collection {
        $prefix = strtoupper(trim($prefix));
        $this->validateOptions($prefix, $blockCount, $plantsPerBlock, $startingSequence);

        return DB::transaction(function () use ($farm, $prefix, $blockCount, $plantsPerBlock, $startingSequence) {
            return collect(range(0, $blockCount - 1))->map(function (int $index) use ($farm, $prefix, $plantsPerBlock, $startingSequence) {
                $letter = chr(ord('A') + $index);
                $sequence = $startingSequence + ($index * $plantsPerBlock);

                return FarmSection::updateOrCreate([
                    'farm_profile_id' => $farm->id,
                    'name' => "Block {$letter}",
                ], [
                    'plant_codenames' => $this->codenames($prefix, $letter, $sequence, $plantsPerBlock),
                    'active' => true,
                ]);
            });
        });
    }

    public function codenames(string $prefix, string $blockLetter, int $startingSequence, int $plantsPerBlock): array
    {
        return collect(range($startingSequence, $startingSequence + $plantsPerBlock - 1))
            ->map(fn (int $sequence) => sprintf('%s%04d%s', $prefix, $sequence, $blockLetter))
            ->all();
    }

    private function validateOptions(string $prefix, int $blockCount, int $plantsPerBlock, int $startingSequence): void
    {
        if (! preg_match('/^[A-Z]{2,4}$/', $prefix)) {
            throw new InvalidArgumentException('The location prefix must contain 2 to 4 uppercase letters.');
        }

        if (! in_array($blockCount, [5, 10], true)) {
            throw new InvalidArgumentException('Generate either 5 or 10 blocks.');
        }

        if ($plantsPerBlock < 1 || $plantsPerBlock > 100) {
            throw new InvalidArgumentException('Plants per block must be between 1 and 100.');
        }

        $lastSequence = $startingSequence + ($blockCount * $plantsPerBlock) - 1;
        if ($startingSequence < 1 || $lastSequence > 9999) {
            throw new InvalidArgumentException('The selected range must fit within a four-digit sequence.');
        }
    }
}
