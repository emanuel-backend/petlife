<?php

namespace App\Modules\Tasks\Services;

use App\Models\Task;
use App\Models\TaskSeries;
use App\Modules\Tasks\Enums\TaskFrequency;
use Carbon\CarbonImmutable;

class RecurrenceScheduler
{
    /**
     * @return array{occurrence_number: int, scheduled_date: string, scheduled_time: ?string}
     */
    public function nextOccurrence(
        TaskSeries $series,
        Task $resolvedTask,
        int $nextOccurrenceNumber,
    ): array {
        $timezone = (string) config('app.timezone');
        $now = CarbonImmutable::now($timezone);
        $startDate = CarbonImmutable::parse($series->start_date->toDateString(), $timezone)->startOfDay();
        $time = $series->start_time;
        $todayIsAvailable = $time === null || $time > $now->format('H:i:s');
        $minimumDate = $now->startOfDay()->addDays($todayIsAvailable ? 0 : 1);
        $resolvedDate = CarbonImmutable::parse($resolvedTask->scheduled_date->toDateString(), $timezone)
            ->addDay();

        if ($resolvedDate->greaterThan($minimumDate)) {
            $minimumDate = $resolvedDate;
        }

        $occurrenceNumber = max(1, $nextOccurrenceNumber);
        $dayOffset = max(0, (int) $startDate->diffInDays($minimumDate, false));

        $occurrenceNumber = match ($series->frequency) {
            TaskFrequency::Daily => max($occurrenceNumber, $dayOffset + 1),
            TaskFrequency::Weekly => max($occurrenceNumber, intdiv($dayOffset + 6, 7) + 1),
            TaskFrequency::Monthly => max(
                $occurrenceNumber,
                $this->monthOffset($startDate, $minimumDate) + 1,
            ),
        };

        $scheduledDate = $this->dateAtOccurrence($startDate, $series->frequency, $occurrenceNumber);

        while ($scheduledDate->lessThan($minimumDate)) {
            $occurrenceNumber++;
            $scheduledDate = $this->dateAtOccurrence($startDate, $series->frequency, $occurrenceNumber);
        }

        return [
            'occurrence_number' => $occurrenceNumber,
            'scheduled_date' => $scheduledDate->toDateString(),
            'scheduled_time' => $time,
        ];
    }

    private function dateAtOccurrence(
        CarbonImmutable $startDate,
        TaskFrequency $frequency,
        int $occurrenceNumber,
    ): CarbonImmutable {
        $interval = $occurrenceNumber - 1;

        return match ($frequency) {
            TaskFrequency::Daily => $startDate->addDays($interval),
            TaskFrequency::Weekly => $startDate->addWeeks($interval),
            TaskFrequency::Monthly => $this->monthlyDate($startDate, $interval),
        };
    }

    private function monthlyDate(CarbonImmutable $startDate, int $monthOffset): CarbonImmutable
    {
        $month = $startDate->startOfMonth()->addMonthsNoOverflow($monthOffset);
        $day = min($startDate->day, $month->daysInMonth);

        return $month->setDay($day);
    }

    private function monthOffset(CarbonImmutable $startDate, CarbonImmutable $targetDate): int
    {
        return (($targetDate->year - $startDate->year) * 12) + $targetDate->month - $startDate->month;
    }
}
