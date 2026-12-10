<?php

namespace App\Modules\Progress\HealthRecords\Models;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetVeterinaryVisit extends Model
{
    protected $fillable = [
        'visited_at',
        'clinic',
        'professional',
        'reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'date',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
