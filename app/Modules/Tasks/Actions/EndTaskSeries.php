<?php

namespace App\Modules\Tasks\Actions;

use App\Models\TaskSeries;
use Illuminate\Support\Facades\DB;

class EndTaskSeries
{
    public function execute(TaskSeries $series): TaskSeries
    {
        return DB::transaction(function () use ($series): TaskSeries {
            $series = TaskSeries::query()->lockForUpdate()->findOrFail($series->getKey());

            if ($series->isActive()) {
                $series->ended_at = now();
                $series->save();
            }

            return $series;
        });
    }
}
