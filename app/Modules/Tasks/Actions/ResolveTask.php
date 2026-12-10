<?php

namespace App\Modules\Tasks\Actions;

use App\Models\Task;
use App\Models\TaskSeries;
use App\Modules\Tasks\Enums\TaskStatus;
use App\Modules\Tasks\Services\RecurrenceScheduler;
use Illuminate\Support\Facades\DB;

class ResolveTask
{
    public function __construct(private readonly RecurrenceScheduler $scheduler) {}

    public function execute(Task $task, TaskStatus $status): Task
    {
        abort_unless(in_array($status, [TaskStatus::Completed, TaskStatus::Canceled], true), 422);

        return DB::transaction(function () use ($task, $status): Task {
            $task = Task::query()->lockForUpdate()->findOrFail($task->getKey());
            abort_unless($task->status === TaskStatus::Pending, 409, 'Esta tarefa já foi concluída ou cancelada.');

            $task->status = $status;
            $task->completed_at = $status === TaskStatus::Completed ? now() : null;
            $task->cancelled_at = $status === TaskStatus::Canceled ? now() : null;
            $task->save();

            if ($task->task_series_id === null) {
                return $task;
            }

            $series = TaskSeries::query()
                ->lockForUpdate()
                ->findOrFail($task->task_series_id);

            if (! $series->isActive()) {
                return $task;
            }

            $nextNumber = ((int) $series->tasks()->max('occurrence_number')) + 1;
            $nextOccurrence = $this->scheduler->nextOccurrence($series, $task, $nextNumber);

            $series->tasks()->create([
                'user_id' => $series->user_id,
                'pet_id' => $series->pet_id,
                'occurrence_number' => $nextOccurrence['occurrence_number'],
                'title' => $series->title,
                'description' => $series->description,
                'scheduled_date' => $nextOccurrence['scheduled_date'],
                'scheduled_time' => $nextOccurrence['scheduled_time'],
            ]);

            return $task;
        });
    }
}
