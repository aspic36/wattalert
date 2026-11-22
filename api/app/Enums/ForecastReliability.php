<?php

namespace App\Enums;

enum ForecastReliability: string
{
    case Normal = 'normal';
    case Provisional = 'provisional';
    case Indeterminate = 'indeterminate';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Prévision fiable',
            self::Provisional => 'Estimation provisoire',
            self::Indeterminate => 'Autonomie indéterminée',
        };
    }
}
