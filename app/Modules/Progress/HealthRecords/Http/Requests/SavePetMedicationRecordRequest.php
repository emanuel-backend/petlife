<?php

namespace App\Modules\Progress\HealthRecords\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetMedicationRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'medication_name' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'started_at' => ['required', 'date_format:Y-m-d'],
            'ended_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:started_at'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
