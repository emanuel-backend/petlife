<?php

namespace App\Modules\Tasks\Http\Requests;

use App\Modules\Tasks\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskIndexRequest extends FormRequest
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
        $statuses = [
            ...array_map(fn (TaskStatus $status): string => $status->value, TaskStatus::cases()),
            'overdue',
        ];

        return [
            'pet_id' => [
                'nullable',
                'integer',
                Rule::exists('pets', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()->getAuthIdentifier())
                ),
            ],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in($statuses)],
        ];
    }
}
