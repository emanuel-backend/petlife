<?php

namespace App\Modules\Tasks\Actions;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTask
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Task
    {
        $pet = $user->pets()->findOrFail($data['pet_id']);
        $isRecurring = (bool) $data['is_recurring'];
        unset($data['is_recurring']);

        return DB::transaction(function () use ($user, $pet, $data, $isRecurring): Task {
            $series = null;

            if ($isRecurring) {
                $series = $user->taskSeries()->create([
                    'pet_id' => $pet->getKey(),
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'frequency' => $data['frequency'],
                    'start_date' => $data['scheduled_date'],
                    'start_time' => $data['scheduled_time'] ?? null,
                ]);
            }

            return $user->tasks()->create([
                'pet_id' => $pet->getKey(),
                'task_series_id' => $series?->getKey(),
                'occurrence_number' => $series === null ? null : 1,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_time' => $data['scheduled_time'] ?? null,
            ]);
        });
    }
}
