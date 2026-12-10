<?php

namespace App\Modules\Tasks\Http\Requests;

use App\Modules\Tasks\Enums\TaskFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTaskRequest extends FormRequest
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
            'pet_id' => [
                'required',
                'integer',
                Rule::exists('pets', 'id')->where(
                    fn ($query) => $query
                        ->where('user_id', $this->user()->getAuthIdentifier())
                        ->whereNull('deleted_at')
                ),
            ],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scheduled_date' => ['required', 'date_format:Y-m-d'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'is_recurring' => ['required', 'boolean'],
            'frequency' => [
                Rule::requiredIf(fn (): bool => $this->boolean('is_recurring')),
                Rule::prohibitedIf(fn (): bool => ! $this->boolean('is_recurring')),
                'nullable',
                Rule::enum(TaskFrequency::class),
            ],
        ];
    }
}
