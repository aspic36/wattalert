<?php

namespace App\Models;

use App\Enums\AlertLevel;
use Database\Factories\MeterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'meter_number',
    'label',
    'usage_type',
    'is_simulated',
    'reference_credit_kwh',
    'alert_state',
    'last_synced_at',
])]
class Meter extends Model
{
    /** @use HasFactory<MeterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_simulated' => 'boolean',
            'reference_credit_kwh' => 'decimal:2',
            'alert_state' => AlertLevel::class,
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function recharges(): HasMany
    {
        return $this->hasMany(Recharge::class);
    }

    public function alertSetting(): HasOne
    {
        return $this->hasOne(AlertSetting::class);
    }

    public function alertNotifications(): HasMany
    {
        return $this->hasMany(AlertNotification::class);
    }

    public function simulationProfile(): HasOne
    {
        return $this->hasOne(SimulationProfile::class);
    }

    public function sharedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function isAccessibleBy(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->sharedUsers()->whereKey($user->id)->exists();
    }

    public function isEditableBy(User $user): bool
    {
        if ($this->user_id === $user->id) {
            return true;
        }

        return $this->sharedUsers()
            ->whereKey($user->id)
            ->wherePivot('role', 'editor')
            ->exists();
    }

    public function latestReading(): ?MeterReading
    {
        return $this->readings()->latest('reading_at')->latest('id')->first();
    }

    public function latestRecharge(): ?Recharge
    {
        return $this->recharges()->latest('recharged_at')->first();
    }
}
