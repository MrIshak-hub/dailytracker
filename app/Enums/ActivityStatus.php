<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Done = 'done';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Done => 'Done',
            self::Pending => 'Pending',
        };
    }

    /** Tailwind classes for a status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Done => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Done => 'bg-emerald-500',
            self::Pending => 'bg-amber-500',
        };
    }
}
