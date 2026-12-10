<?php

namespace App\Modules\Progress\HealthRecords\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetMedicationRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pet_id' => $this->pet_id,
            'medication_name' => $this->medication_name,
            'instructions' => $this->instructions,
            'started_at' => $this->started_at->toDateString(),
            'ended_at' => $this->ended_at?->toDateString(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
