<?php

namespace App\Modules\Progress\HealthRecords\Models;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetVaccinationRecord extends Model
{
    protected $fillable = [
        'vaccine_name',
        'applied_at',
        'next_due_at',
        'professional',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'date',
            'next_due_at' => 'date',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
