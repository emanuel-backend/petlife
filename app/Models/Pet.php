<?php

namespace App\Models;

use App\Modules\Progress\HealthRecords\Models\PetHealthObservation;
use App\Modules\Progress\HealthRecords\Models\PetMedicationRecord;
use App\Modules\Progress\HealthRecords\Models\PetVaccinationRecord;
use App\Modules\Progress\HealthRecords\Models\PetVeterinaryVisit;
use App\Modules\Progress\HealthRecords\Models\PetWeightRecord;
use App\Modules\Progress\PetDevelopment\Models\PetDevelopmentRecord;
use App\Modules\Progress\PetDevelopment\Models\PetMilestone;
use Database\Factories\PetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    /** @use HasFactory<PetFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'species',
        'breed',
        'birth_date',
        'sex',
        'weight',
        'photo_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'weight' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function taskSeries(): HasMany
    {
        return $this->hasMany(TaskSeries::class);
    }

    public function weightRecords(): HasMany
    {
        return $this->hasMany(PetWeightRecord::class);
    }

    public function vaccinationRecords(): HasMany
    {
        return $this->hasMany(PetVaccinationRecord::class);
    }

    public function veterinaryVisits(): HasMany
    {
        return $this->hasMany(PetVeterinaryVisit::class);
    }

    public function medicationRecords(): HasMany
    {
        return $this->hasMany(PetMedicationRecord::class);
    }

    public function healthObservations(): HasMany
    {
        return $this->hasMany(PetHealthObservation::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(PetMilestone::class);
    }

    public function developmentRecords(): HasMany
    {
        return $this->hasMany(PetDevelopmentRecord::class);
    }
}
