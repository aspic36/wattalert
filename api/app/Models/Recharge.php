<?php

namespace App\Models;

use App\Enums\RechargeSource;
use Database\Factories\RechargeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['meter_id', 'recharged_at', 'amount_kwh', 'credit_after_kwh', 'source'])]
class Recharge extends Model
{
    /** @use HasFactory<RechargeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recharged_at' => 'datetime',
            'amount_kwh' => 'decimal:2',
            'credit_after_kwh' => 'decimal:2',
            'source' => RechargeSource::class,
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
