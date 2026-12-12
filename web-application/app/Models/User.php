<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LogicException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'archived_at',
        'preferred_language',
        'default_farm_profile_id',
        'text_size',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'archived_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function submittedCases()
    {
        return $this->hasMany(PlantCase::class, 'submitted_by');
    }

    public function defaultFarmProfile()
    {
        return $this->belongsTo(FarmProfile::class, 'default_farm_profile_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class, 'created_by');
    }

    public function isOperational(): bool
    {
        return ! $this->isArchived()
            && $this->status === 'active'
            && in_array($this->role, ['farm_owner', 'monitoring_personnel'], true);
    }

    public function canSubmitScreenings(): bool
    {
        return $this->isOperational() && $this->role === 'monitoring_personnel';
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function canLogIn(): bool
    {
        return ! $this->isArchived() && $this->status === 'active';
    }

    public function archive(): void
    {
        if ($this->role === 'system_administrator' && static::query()
            ->where('role', 'system_administrator')
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->whereKeyNot($this->getKey())
            ->doesntExist()) {
            throw new LogicException('The last active system administrator cannot be archived.');
        }

        $this->forceFill(['archived_at' => now(), 'status' => 'inactive'])->save();
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null, 'status' => 'active'])->save();
    }
}
