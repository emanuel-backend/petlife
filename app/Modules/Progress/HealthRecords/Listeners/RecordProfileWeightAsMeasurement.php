<?php

namespace App\Modules\Progress\HealthRecords\Listeners;

use App\Models\Pet;
use App\Modules\Pets\Events\PetProfileWeightChanged;
use App\Modules\Progress\HealthRecords\Actions\SynchronizePetWeight;

class RecordProfileWeightAsMeasurement
{
    public function __construct(private readonly SynchronizePetWeight $synchronizePetWeight) {}

    public function handle(PetProfileWeightChanged $event): void
    {
        $pet = Pet::withTrashed()->findOrFail($event->petId);

        if (! $pet->weightRecords()->exists()) {
            return;
        }

        if ($event->weight === null) {
            $this->synchronizePetWeight->execute($event->petId);

            return;
        }

        $pet->weightRecords()->create([
            'weight' => $event->weight,
            'measured_at' => now()->toDateString(),
        ]);
    }
}
