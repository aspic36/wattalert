<?php

namespace App\Models;

use App\Enums\SimulationLevel;
use Database\Factories\SimulationProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['meter_id', 'profile', 'evening_peak', 'noise_pct', 'speed_factor', 'is_active', 'seed'])]
class SimulationProfile extends Model
{
    /** @use HasFactory<SimulationProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile' => SimulationLevel::class,
            'evening_peak' => 'boolean',
            'noise_pct' => 'integer',
            'speed_factor' => 'integer',
            'is_active' => 'boolean',
            'seed' => 'integer',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
