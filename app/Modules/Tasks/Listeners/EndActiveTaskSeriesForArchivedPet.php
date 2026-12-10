<?php

namespace App\Modules\Tasks\Listeners;

use App\Models\TaskSeries;
use App\Modules\Pets\Events\PetArchived;

class EndActiveTaskSeriesForArchivedPet
{
    public function handle(PetArchived $event): void
    {
        $series = TaskSeries::query()
            ->where('pet_id', $event->petId)
            ->whereNull('ended_at')
            ->lockForUpdate()
            ->get();

        $endedAt = now();

        foreach ($series as $taskSeries) {
            $taskSeries->ended_at = $endedAt;
            $taskSeries->save();
        }
    }
}
