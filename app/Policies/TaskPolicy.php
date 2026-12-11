<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Modules\Tasks\Enums\TaskStatus;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $user->is($task->user);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->is($task->user)
            && $task->status === TaskStatus::Pending
            && $user->pets()->whereKey($task->pet_id)->exists();
    }

    public function resolve(User $user, Task $task): bool
    {
        return $user->is($task->user) && $task->status === TaskStatus::Pending;
    }
}
