<?php

namespace App\Modules\Progress\PetDevelopment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePetMilestoneRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'occurred_at' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
