<?php

namespace App\Enums;

enum ActivityPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-slate-100 text-slate-600',
            self::Normal => 'bg-sky-50 text-sky-700',
            self::High => 'bg-orange-50 text-orange-700',
            self::Critical => 'bg-rose-50 text-rose-700',
        };
    }

    /** Used to sort the daily board: critical work first. */
    public function weight(): int
    {
        return match ($this) {
            self::Critical => 0,
            self::High => 1,
            self::Normal => 2,
            self::Low => 3,
        };
    }
}
