<?php

namespace App\Modules\Progress\PetDevelopment\Models;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetDevelopmentRecord extends Model
{
    protected $fillable = [
        'title',
        'description',
        'observed_at',
    ];

    protected function casts(): array
    {
        return [
            'observed_at' => 'date',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
