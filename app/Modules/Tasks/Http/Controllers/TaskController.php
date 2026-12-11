<?php

namespace App\Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Modules\Tasks\Actions\CreateTask;
use App\Modules\Tasks\Actions\EndTaskSeries;
use App\Modules\Tasks\Actions\ResolveTask;
use App\Modules\Tasks\Actions\UpdateTask;
use App\Modules\Tasks\Enums\TaskFrequency;
use App\Modules\Tasks\Enums\TaskStatus;
use App\Modules\Tasks\Http\Requests\CreateTaskRequest;
use App\Modules\Tasks\Http\Requests\TaskIndexRequest;
use App\Modules\Tasks\Http\Requests\UpdateTaskRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(TaskIndexRequest $request): Response
    {
        Gate::authorize('viewAny', Task::class);
        $filters = $request->validated();
        $query = $request->user()->tasks()->with([
            'pet' => fn ($query) => $query->withTrashed(),
            'series',
        ]);

        if (! empty($filters['pet_id'])) {
            $query->where('pet_id', $filters['pet_id']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('scheduled_date', $filters['date']);
        }

        if (($filters['status'] ?? null) === 'overdue') {
            $today = now()->toDateString();
            $time = now()->format('H:i:s');
            $query
                ->where('status', TaskStatus::Pending->value)
                ->where(function ($query) use ($today, $time): void {
                    $query->whereDate('scheduled_date', '<', $today)
                        ->orWhere(function ($query) use ($today, $time): void {
                            $query->whereDate('scheduled_date', $today)
                                ->whereNotNull('scheduled_time')
                                ->where('scheduled_time', '<', $time);
                        });
                });
        } elseif (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $tasks = $query
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Task $task): array => $this->taskData($task));

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'filters' => [
                'pet_id' => $filters['pet_id'] ?? '',
                'date' => $filters['date'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'pets' => $request->user()->pets()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statusOptions' => [
                ...array_map(
                    fn (TaskStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                    TaskStatus::cases(),
                ),
                ['value' => 'overdue', 'label' => 'Atrasadas'],
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Task::class);

        return Inertia::render('Tasks/Create', [
            'pets' => $request->user()->pets()
                ->orderBy('name')
                ->get(['id', 'name']),
            'frequencies' => $this->frequencyOptions(),
        ]);
    }

    public function store(CreateTaskRequest $request, CreateTask $createTask): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('create', Task::class);

        $task = $createTask->execute($user, $request->validated());

        return to_route('tasks.show', $task)->with('status', 'Tarefa cadastrada com sucesso.');
    }

    public function show(Request $request, string $task): Response
    {
        $task = $request->user()->tasks()
            ->with(['pet' => fn ($query) => $query->withTrashed(), 'series'])
            ->findOrFail($task);
        Gate::authorize('view', $task);

        return Inertia::render('Tasks/Show', [
            'task' => $this->taskData($task),
        ]);
    }

    public function edit(Request $request, string $task): Response
    {
        $task = $request->user()->tasks()
            ->with(['pet' => fn ($query) => $query->withTrashed(), 'series'])
            ->findOrFail($task);
        Gate::authorize('update', $task);

        return Inertia::render('Tasks/Edit', [
            'task' => $this->taskData($task),
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        string $task,
        UpdateTask $updateTask,
    ): RedirectResponse {
        $task = $request->user()->tasks()->findOrFail($task);
        Gate::authorize('update', $task);
        $updateTask->execute($task, $request->validated());

        return to_route('tasks.show', $task)->with('status', 'Tarefa atualizada.');
    }

    public function complete(Request $request, string $task, ResolveTask $resolveTask): RedirectResponse
    {
        $task = $request->user()->tasks()->findOrFail($task);
        Gate::authorize('resolve', $task);
        $resolveTask->execute($task, TaskStatus::Completed);

        return to_route('tasks.index')->with('status', 'Tarefa concluída.');
    }

    public function cancel(Request $request, string $task, ResolveTask $resolveTask): RedirectResponse
    {
        $task = $request->user()->tasks()->findOrFail($task);
        Gate::authorize('resolve', $task);
        $resolveTask->execute($task, TaskStatus::Canceled);

        return to_route('tasks.index')->with('status', 'Tarefa cancelada.');
    }

    public function endSeries(Request $request, string $taskSeries, EndTaskSeries $endTaskSeries): RedirectResponse
    {
        $series = $request->user()->taskSeries()->findOrFail($taskSeries);
        Gate::authorize('end', $series);
        $endTaskSeries->execute($series);

        return back()->with('status', 'Recorrência encerrada. O histórico foi preservado.');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function frequencyOptions(): array
    {
        return array_map(
            fn (TaskFrequency $frequency): array => [
                'value' => $frequency->value,
                'label' => $frequency->label(),
            ],
            TaskFrequency::cases(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function taskData(Task $task): array
    {
        $pet = $task->pet;
        $pet = $pet !== null && (int) $pet->user_id === (int) $task->user_id
            ? $pet
            : null;
        $series = $task->series;
        $series = $pet !== null
            && $series !== null
            && (int) $series->user_id === (int) $task->user_id
            && (int) $series->pet_id === (int) $task->pet_id
                ? $series
                : null;

        return [
            'id' => $task->getKey(),
            'pet_id' => $pet?->getKey(),
            'pet_name' => $pet?->name ?? 'Pet indisponível',
            'title' => $task->title,
            'description' => $task->description,
            'scheduled_date' => $task->scheduled_date->toDateString(),
            'scheduled_time' => $task->scheduled_time === null
                ? null
                : substr($task->scheduled_time, 0, 5),
            'status' => $task->status->value,
            'status_label' => $task->status->label(),
            'is_overdue' => $this->isOverdue($task),
            'completed_at' => $task->completed_at?->toISOString(),
            'series_id' => $series?->getKey(),
            'series_frequency' => $series?->frequency?->value,
            'series_frequency_label' => $series?->frequency?->label(),
            'series_active' => $series?->isActive() ?? false,
            'occurrence_number' => $series === null ? null : $task->occurrence_number,
        ];
    }

    private function isOverdue(Task $task): bool
    {
        if ($task->status !== TaskStatus::Pending) {
            return false;
        }

        $date = $task->scheduled_date->toDateString();
        $today = now()->toDateString();

        if ($date < $today) {
            return true;
        }

        if ($date > $today || $task->scheduled_time === null) {
            return false;
        }

        return $task->scheduled_time < now()->format('H:i:s');
    }
}
