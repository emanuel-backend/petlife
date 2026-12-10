<?php

namespace App\Modules\Progress\HealthRecords\Actions;

use App\Models\Pet;

class SynchronizePetWeight
{
    public function execute(int $petId): void
    {
        $pet = Pet::withTrashed()->findOrFail($petId);
        $latestWeight = $pet->weightRecords()
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->value('weight');

        $pet->forceFill(['weight' => $latestWeight])->saveQuietly();
    }
}
