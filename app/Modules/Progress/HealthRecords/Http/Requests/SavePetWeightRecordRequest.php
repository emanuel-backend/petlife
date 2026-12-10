<?php

namespace App\Modules\Progress\HealthRecords\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetWeightRecordRequest extends FormRequest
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
            'weight' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999.99'],
            'measured_at' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
