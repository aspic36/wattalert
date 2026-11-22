<?php

namespace App\Enums;

enum AlertLevel: string
{
    case Comfortable = 'comfortable';
    case Info = 'info';
    case Warning = 'warning';
    case Urgent = 'urgent';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Comfortable => 'Confortable',
            self::Info => 'Information',
            self::Warning => 'Avertissement',
            self::Urgent => 'Urgent',
            self::Critical => 'Critique',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Comfortable => '#12B76A',
            self::Info => '#2F80ED',
            self::Warning => '#F5A623',
            self::Urgent => '#E8590C',
            self::Critical => '#C92A2A',
        };
    }

    public function isAlert(): bool
    {
        return $this !== self::Comfortable;
    }
}
