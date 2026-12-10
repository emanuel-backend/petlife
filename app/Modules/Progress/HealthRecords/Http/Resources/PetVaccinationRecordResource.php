<?php

namespace App\Modules\Progress\HealthRecords\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetVaccinationRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pet_id' => $this->pet_id,
            'vaccine_name' => $this->vaccine_name,
            'applied_at' => $this->applied_at->toDateString(),
            'next_due_at' => $this->next_due_at?->toDateString(),
            'professional' => $this->professional,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
