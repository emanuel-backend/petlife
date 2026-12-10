<?php

namespace App\Modules\Progress\HealthRecords\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetVaccinationRecordRequest extends FormRequest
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
            'vaccine_name' => ['required', 'string', 'max:255'],
            'applied_at' => ['required', 'date_format:Y-m-d'],
            'next_due_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:applied_at'],
            'professional' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
