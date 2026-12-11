<?php

namespace App\Modules\Progress\HealthRecords\Actions;

use App\Models\Pet;
use Illuminate\Support\Facades\DB;

class SynchronizePetWeight
{
    public function execute(int $petId): void
    {
        DB::transaction(function () use ($petId): void {
            $pet = Pet::withTrashed()->lockForUpdate()->findOrFail($petId);
            $latestWeight = $pet->weightRecords()
                ->orderByDesc('measured_at')
                ->orderByDesc('id')
                ->value('weight');

            $pet->forceFill(['weight' => $latestWeight])->saveQuietly();
        });
    }
}
