<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantCase extends Model
{
    protected $table = 'cases';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'observed_at' => 'date',
            'reviewed_at' => 'datetime',
            'owner_recommendation_updated_at' => 'datetime',
            'referred_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function recommendationAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_recommendation_by');
    }

    public function farmProfile()
    {
        return $this->belongsTo(FarmProfile::class);
    }

    public function images()
    {
        return $this->hasMany(CaseImage::class, 'case_id');
    }

    public function predictions()
    {
        return $this->hasMany(Prediction::class, 'case_id');
    }

    public function latestPrediction()
    {
        return $this->hasOne(Prediction::class, 'case_id')->latestOfMany();
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class, 'case_id')->latest();
    }

    public function scopeReportable(Builder $query): Builder
    {
        // Every completed screening is reportable, including healthy results.
        return $query;
    }

    public function scopeRecordedBetween(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        // Keep the full final day, including imported timestamps with fractional seconds.
        return $query->whereBetween('cases.created_at', [
            $start->startOfDay()->toDateTimeString(),
            $end->endOfDay()->format('Y-m-d H:i:s.u'),
        ]);
    }

    public function scopeOutcome(Builder $query, string $outcome): Builder
    {
        return $query->where(function (Builder $cases) use ($outcome) {
            $cases->whereHas('latestPrediction', fn (Builder $prediction) => $prediction->whereRaw(Prediction::outcomeSql().' = ?', [$outcome])
            );
            if ($outcome === 'unavailable') {
                $cases->orWhereDoesntHave('latestPrediction');
            }
        });
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->reportable();

        // Farm Owners already review every report in the deployment. Monitoring
        // Personnel use the same read scope so they can coordinate on cases,
        // while write permissions remain restricted to the original submitter.
        return $query;
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->isReportable()
            && in_array($user->role, ['farm_owner', 'monitoring_personnel', 'system_administrator'], true);
    }

    public function wasSubmittedBy(User $user): bool
    {
        return $this->submitted_by === $user->id;
    }

    public function isReportable(): bool
    {
        return true;
    }
}
