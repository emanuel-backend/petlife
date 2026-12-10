<?php

namespace App\Modules\Progress\HealthRecords\Observers;

use App\Modules\Progress\HealthRecords\Actions\SynchronizePetWeight;
use App\Modules\Progress\HealthRecords\Models\PetWeightRecord;

class PetWeightRecordObserver
{
    public function __construct(private readonly SynchronizePetWeight $synchronizePetWeight) {}

    public function saved(PetWeightRecord $record): void
    {
        $this->synchronizePetWeight->execute($record->pet_id);
    }

    public function deleted(PetWeightRecord $record): void
    {
        $this->synchronizePetWeight->execute($record->pet_id);
    }
}
