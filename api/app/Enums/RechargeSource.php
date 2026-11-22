<?php

namespace App\Enums;

enum RechargeSource: string
{
    case User = 'user';
    case Simulation = 'simulation';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Utilisateur',
            self::Simulation => 'Simulation',
        };
    }
}
