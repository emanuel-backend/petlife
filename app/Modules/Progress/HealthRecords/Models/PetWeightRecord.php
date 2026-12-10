<?php

namespace App\Modules\Progress\HealthRecords\Models;

use App\Models\Pet;
use App\Modules\Progress\HealthRecords\Observers\PetWeightRecordObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetWeightRecord extends Model
{
    protected $fillable = [
        'weight',
        'measured_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'measured_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::observe(PetWeightRecordObserver::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
