<?php

namespace App\Modules\Progress\HealthRecords\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetVeterinaryVisitRequest extends FormRequest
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
            'visited_at' => ['required', 'date_format:Y-m-d'],
            'clinic' => ['nullable', 'string', 'max:255'],
            'professional' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
