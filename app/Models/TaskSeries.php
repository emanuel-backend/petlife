<?php

namespace App\Models;

use App\Modules\Tasks\Enums\TaskFrequency;
use Database\Factories\TaskSeriesFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskSeries extends Model
{
    /** @use HasFactory<TaskSeriesFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pet_id',
        'title',
        'description',
        'frequency',
        'start_date',
        'start_time',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'frequency' => TaskFrequency::class,
            'start_date' => 'date',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'task_series_id');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}
