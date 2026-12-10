<?php

namespace App\Modules\Progress\PetDevelopment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetDevelopmentRecordRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'observed_at' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
