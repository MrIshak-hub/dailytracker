<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\ActivityStatus;
use Database\Factories\ActivityUpdateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One status change on an activity. Rows are append-only: once written they
 * are never edited or deleted, which keeps the handover trail trustworthy.
 */
class ActivityUpdate extends Model
{
    /** @use HasFactory<ActivityUpdateFactory> */
    use HasFactory;

    protected $fillable = [
        'activity_id', 'user_id', 'activity_date', 'status', 'remark',
        'updater_name', 'updater_staff_id', 'updater_email', 'updater_phone',
        'updater_department', 'updater_job_title', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => DateOnly::class,
            'status' => ActivityStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity updates are immutable.'));
        static::deleting(fn () => throw new LogicException('Activity updates are immutable.'));
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeBetweenDates(Builder $query, string $from, string $to): void
    {
        $query->whereBetween('activity_date', [$from, $to]);
    }
}
