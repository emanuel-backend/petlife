<?php

namespace App\Modules\Tasks\Actions;

use App\Models\Task;

class UpdateTask
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Task $task, array $data): Task
    {
        $task->fill($data);
        $task->save();

        return $task;
    }
}
