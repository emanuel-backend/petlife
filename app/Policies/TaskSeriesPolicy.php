<?php

namespace App\Policies;

use App\Models\TaskSeries;
use App\Models\User;

class TaskSeriesPolicy
{
    public function end(User $user, TaskSeries $series): bool
    {
        return $user->is($series->user) && $series->isActive();
    }
}
