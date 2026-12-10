<?php

use App\Models\Pet;
use App\Models\Task;
use App\Models\User;
use App\Modules\Tasks\Enums\TaskStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

function createTaskProgressTask(User $user, Pet $pet, array $overrides = []): Task
{
    return $user->tasks()->create(array_merge([
        'pet_id' => $pet->getKey(),
        'title' => 'Cuidado diário',
        'description' => null,
        'scheduled_date' => '2026-12-04',
        'scheduled_time' => null,
        'status' => TaskStatus::Pending,
    ], $overrides));
}

function createTaskProgressPet(User $user, string $name = 'Rex'): Pet
{
    return $user->pets()->create([
        'name' => $name,
        'species' => 'dog',
    ]);
}

it('adds a nullable cancellation timestamp without replacing task data', function () {
    expect(Schema::hasColumn('tasks', 'cancelled_at'))->toBeTrue();

    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    $task = createTaskProgressTask($user, $pet, [
        'title' => 'Registro existente',
        'status' => TaskStatus::Canceled,
        'updated_at' => '2026-12-03 12:00:00',
    ]);

    expect($task->fresh()->title)->toBe('Registro existente')
        ->and($task->fresh()->cancelled_at)->toBeNull();
});

it('records cancellation and keeps the cancellation timestamp null on completion', function () {
    CarbonImmutable::setTestNow('2026-12-04 09:32:28');
    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    $canceled = createTaskProgressTask($user, $pet);
    $completed = createTaskProgressTask($user, $pet, [
        'title' => 'Tarefa concluída',
        'cancelled_at' => '2026-12-01 10:00:00',
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.cancel', $canceled))
        ->assertRedirect(route('tasks.index'));

    $this->patch(route('tasks.complete', $completed))
        ->assertRedirect(route('tasks.index'));

    expect($canceled->fresh()->status)->toBe(TaskStatus::Canceled)
        ->and($canceled->fresh()->cancelled_at?->format('Y-m-d H:i:s'))->toBe('2026-12-04 09:32:28')
        ->and($canceled->fresh()->completed_at)->toBeNull()
        ->and($completed->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($completed->fresh()->completed_at?->format('Y-m-d H:i:s'))->toBe('2026-12-04 09:32:28')
        ->and($completed->fresh()->cancelled_at)->toBeNull();

    CarbonImmutable::setTestNow();
});

it('calculates status metrics, future pending tasks, overdue tasks, and the rate excluding cancellations', function () {
    CarbonImmutable::setTestNow('2026-12-04 09:32:28');
    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    createTaskProgressTask($user, $pet, [
        'status' => TaskStatus::Completed,
        'completed_at' => '2026-12-04 08:00:00',
    ]);
    $future = createTaskProgressTask($user, $pet, [
        'scheduled_date' => '2026-12-05',
        'scheduled_time' => '10:00:00',
    ]);
    createTaskProgressTask($user, $pet, [
        'scheduled_date' => '2026-12-03',
    ]);
    createTaskProgressTask($user, $pet, [
        'status' => TaskStatus::Canceled,
        'cancelled_at' => '2026-12-04 09:00:00',
    ]);

    $response = $this->actingAs($user)->getJson(route('api.task-progress.index', [
        'from' => '2026-12-03',
        'to' => '2026-12-05',
        'pet_id' => $pet->id,
    ]))->assertOk();

    $response->assertJsonPath('metrics.completed', 1)
        ->assertJsonPath('metrics.pending', 2)
        ->assertJsonPath('metrics.overdue', 1)
        ->assertJsonPath('metrics.canceled', 1)
        ->assertJsonPath('metrics.completion_rate', 1 / 3)
        ->assertJsonPath('history.data.0.id', $future->id)
        ->assertJsonPath('history.data.0.is_overdue', false)
        ->assertJsonPath('history.data.3.is_overdue', true);

    CarbonImmutable::setTestNow();
});

it('counts each recurring occurrence and includes both date-range boundaries', function () {
    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    $series = $user->taskSeries()->create([
        'pet_id' => $pet->id,
        'title' => 'Alimentar',
        'frequency' => 'daily',
        'start_date' => '2026-12-03',
        'start_time' => '08:00:00',
    ]);

    $first = $series->tasks()->create([
        'user_id' => $user->id,
        'pet_id' => $pet->id,
        'occurrence_number' => 1,
        'title' => 'Alimentar',
        'scheduled_date' => '2026-12-03',
        'status' => TaskStatus::Completed,
        'completed_at' => '2026-12-03 08:30:00',
    ]);
    $last = $series->tasks()->create([
        'user_id' => $user->id,
        'pet_id' => $pet->id,
        'occurrence_number' => 2,
        'title' => 'Alimentar',
        'scheduled_date' => '2026-12-04',
        'status' => TaskStatus::Pending,
    ]);
    createTaskProgressTask($user, $pet, [
        'scheduled_date' => '2026-12-02',
    ]);

    $response = $this->actingAs($user)->getJson(route('api.task-progress.index', [
        'from' => '2026-12-03',
        'to' => '2026-12-04',
    ]))->assertOk();

    $response->assertJsonPath('metrics.completed', 1)
        ->assertJsonPath('metrics.pending', 1)
        ->assertJsonPath('metrics.completion_rate', 0.5)
        ->assertJsonCount(2, 'history.data')
        ->assertJsonPath('history.data.0.id', $last->id)
        ->assertJsonPath('history.data.1.id', $first->id);
});

it('returns a null completion rate when only canceled tasks match', function () {
    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    createTaskProgressTask($user, $pet, [
        'status' => TaskStatus::Canceled,
        'cancelled_at' => '2026-12-04 09:00:00',
    ]);

    $this->actingAs($user)
        ->getJson(route('api.task-progress.index', [
            'from' => '2026-12-04',
            'to' => '2026-12-04',
        ]))
        ->assertOk()
        ->assertJsonPath('metrics.completed', 0)
        ->assertJsonPath('metrics.pending', 0)
        ->assertJsonPath('metrics.canceled', 1)
        ->assertJsonPath('metrics.completion_rate', null);
});

it('orders resolved tasks by event time and pending tasks by their scheduled time', function () {
    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    $completed = createTaskProgressTask($user, $pet, [
        'scheduled_date' => '2026-12-03',
        'status' => TaskStatus::Completed,
        'completed_at' => '2026-12-04 10:00:00',
    ]);
    $pending = createTaskProgressTask($user, $pet, [
        'scheduled_date' => '2026-12-04',
        'scheduled_time' => '09:00:00',
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('api.task-progress.index', [
            'from' => '2026-12-03',
            'to' => '2026-12-04',
        ]))->assertOk();

    $response
        ->assertJsonPath('history.data.0.id', $completed->id)
        ->assertJsonPath('history.data.0.event_at', '2026-12-04T13:00:00.000000Z')
        ->assertJsonPath('history.data.1.id', $pending->id)
        ->assertJsonPath('history.data.1.event_at', '2026-12-04T12:00:00.000000Z');
});

it('validates the period and isolates task progress by authenticated user', function () {
    $owner = User::factory()->create();
    $ownerPet = createTaskProgressPet($owner);
    $ownerTask = createTaskProgressTask($owner, $ownerPet);
    $otherUser = User::factory()->create();
    $otherPet = createTaskProgressPet($otherUser, 'Luna');
    createTaskProgressTask($otherUser, $otherPet);

    $this->actingAs($owner)
        ->getJson(route('api.task-progress.index', [
            'from' => '2026-12-05',
            'to' => '2026-12-04',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to');

    $this->getJson(route('api.task-progress.index', [
        'from' => '2026-12-04',
        'to' => '2026-12-04',
        'pet_id' => $otherPet->id,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pet_id');

    $response = $this->getJson(route('api.task-progress.index', [
        'from' => '2026-12-04',
        'to' => '2026-12-04',
    ]))->assertOk();

    $response->assertJsonPath('metrics.pending', 1)
        ->assertJsonPath('history.data.0.id', $ownerTask->id)
        ->assertJsonMissing(['id' => $otherPet->id]);
});

it('requires authentication and reports the application timezone', function () {
    $this->getJson(route('api.task-progress.index', [
        'from' => '2026-12-04',
        'to' => '2026-12-04',
    ]))->assertUnauthorized();

    $user = User::factory()->create();
    $pet = createTaskProgressPet($user);
    createTaskProgressTask($user, $pet);

    $this->actingAs($user)
        ->getJson(route('api.task-progress.index', [
            'from' => '2026-12-04',
            'to' => '2026-12-04',
        ]))
        ->assertOk()
        ->assertJsonPath('timezone', 'America/Sao_Paulo');
});
