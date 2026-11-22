<?php

namespace App\Enums;

enum SimulationLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Faible',
            self::Medium => 'Moyen',
            self::High => 'Élevé',
        };
    }

    public function dailyKwh(): float
    {
        return match ($this) {
            self::Low => 3.0,
            self::Medium => 5.4,
            self::High => 9.0,
        };
    }
}
