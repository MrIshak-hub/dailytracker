<?php

namespace App\Models;

use App\Enums\ActivityPriority;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    /** Suggested categories; users may type their own. */
    public const CATEGORIES = [
        'SMS & Messaging', 'Monitoring', 'Backups', 'Database', 'Infrastructure',
        'Security', 'Reporting', 'Customer Support',
    ];

    protected $fillable = ['title', 'description', 'category', 'priority', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'priority' => ActivityPriority::class,
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ActivityUpdate::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
