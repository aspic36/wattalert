<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\RechargeSource;
use App\Models\Meter;
use App\Models\Recharge;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class RechargeService
{
    public function record(
        Meter $meter,
        float $amountKwh,
        ?CarbonInterface $rechargedAt = null,
        RechargeSource $source = RechargeSource::User,
    ): Recharge {
        $rechargedAt ??= now();

        if ($rechargedAt->isFuture()) {
            throw ValidationException::withMessages([
                'recharged_at' => 'La date de recharge ne peut pas être dans le futur.',
            ]);
        }

        if ($amountKwh <= 0) {
            throw ValidationException::withMessages([
                'amount_kwh' => 'La quantité rechargée doit être supérieure à zéro.',
            ]);
        }

        $currentCredit = (float) ($meter->latestReading()?->credit_kwh ?? 0);
        $creditAfter = round($currentCredit + $amountKwh, 2);

        $recharge = $meter->recharges()->create([
            'recharged_at' => $rechargedAt,
            'amount_kwh' => $amountKwh,
            'credit_after_kwh' => $creditAfter,
            'source' => $source,
        ]);

        $meter->forceFill([
            'reference_credit_kwh' => $creditAfter,
            'alert_state' => AlertLevel::Comfortable,
        ])->save();

        $meter->readings()->create([
            'reading_at' => $rechargedAt,
            'credit_kwh' => $creditAfter,
            'consumption_kwh' => 0,
        ]);

        return $recharge;
    }
}
