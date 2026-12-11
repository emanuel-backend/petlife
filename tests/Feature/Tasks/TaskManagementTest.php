<?php

use App\Models\Pet;
use App\Models\Task;
use App\Models\TaskSeries;
use App\Models\User;
use App\Modules\Tasks\Enums\TaskStatus;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function createTaskFor(User $user, Pet $pet, array $overrides = []): Task
{
    return $user->tasks()->create(array_merge([
        'pet_id' => $pet->getKey(),
        'title' => 'Dar banho',
        'description' => 'Usar shampoo neutro.',
        'scheduled_date' => now()->toDateString(),
        'scheduled_time' => null,
    ], $overrides));
}

function createRecurringTaskFor(
    User $user,
    Pet $pet,
    string $frequency,
    string $startDate,
    ?string $startTime = null,
    array $overrides = [],
): Task {
    $series = $user->taskSeries()->create(array_merge([
        'pet_id' => $pet->getKey(),
        'title' => 'Dar banho',
        'description' => 'Usar shampoo neutro.',
        'frequency' => $frequency,
        'start_date' => $startDate,
        'start_time' => $startTime,
    ], $overrides));

    return $user->tasks()->create([
        'pet_id' => $pet->getKey(),
        'task_series_id' => $series->getKey(),
        'occurrence_number' => 1,
        'title' => $series->title,
        'description' => $series->description,
        'scheduled_date' => $startDate,
        'scheduled_time' => $startTime,
    ]);
}

it('requires authentication and creates a one-time task for an owned pet', function () {
    $this->get(route('tasks.index'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $this->actingAs($user);

    $this->post(route('tasks.store'), [
        'pet_id' => $pet->id,
        'title' => 'Consulta veterinária',
        'description' => '',
        'scheduled_date' => now()->addDay()->toDateString(),
        'scheduled_time' => '',
        'is_recurring' => false,
        'frequency' => '',
    ])->assertRedirect();

    $task = $user->tasks()->sole();

    expect($task->pet_id)->toBe($pet->id)
        ->and($task->task_series_id)->toBeNull()
        ->and($task->status)->toBe(TaskStatus::Pending);
});

it('rejects invalid input and pets that belong to another user', function () {
    $user = User::factory()->create();
    $otherUserPet = User::factory()->create()->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
    ]);
    $this->actingAs($user);

    $this->post(route('tasks.store'), [
        'pet_id' => $otherUserPet->id,
        'title' => '',
        'scheduled_date' => 'not-a-date',
        'is_recurring' => true,
        'frequency' => '',
    ])->assertSessionHasErrors(['pet_id', 'title', 'scheduled_date', 'frequency']);

    expect($user->tasks()->count())->toBe(0);
});

it('creates the next weekly occurrence after completing the current task', function () {
    CarbonImmutable::setTestNow('2026-12-04 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $this->actingAs($user);

    $this->post(route('tasks.store'), [
        'pet_id' => $pet->id,
        'title' => 'Passear',
        'description' => 'Parque da cidade.',
        'scheduled_date' => '2026-12-04',
        'scheduled_time' => '09:00',
        'is_recurring' => true,
        'frequency' => 'weekly',
    ])->assertRedirect();

    $first = $user->tasks()->sole();
    expect($first->task_series_id)->not->toBeNull();

    $this->patch(route('tasks.complete', $first))
        ->assertRedirect(route('tasks.index'));

    expect($first->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($first->fresh()->completed_at)->not->toBeNull();

    $next = $user->tasks()->where('occurrence_number', 2)->sole();
    expect($next->scheduled_date->toDateString())->toBe('2026-12-11')
        ->and($next->scheduled_time)->toStartWith('09:00')
        ->and($next->title)->toBe('Passear')
        ->and($user->tasks()->count())->toBe(2);
});

it('skips elapsed daily occurrences and uses the configured timezone', function () {
    CarbonImmutable::setTestNow('2026-12-04 10:00:00');
    expect(config('app.timezone'))->toBe('America/Sao_Paulo');

    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Mimi',
        'species' => 'cat',
    ]);
    $task = createRecurringTaskFor($user, $pet, 'daily', '2026-12-01', '08:00:00');
    $this->actingAs($user);

    $this->patch(route('tasks.complete', $task))->assertRedirect(route('tasks.index'));

    $next = $user->tasks()->where('occurrence_number', 5)->sole();
    expect($next->scheduled_date->toDateString())->toBe('2026-12-05')
        ->and($next->scheduled_time)->toStartWith('08:00');
});

it('uses the last day of a short month for a monthly recurrence', function () {
    CarbonImmutable::setTestNow('2027-01-31 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Nemo',
        'species' => 'fish',
    ]);
    $task = createRecurringTaskFor($user, $pet, 'monthly', '2027-01-31');
    $this->actingAs($user);

    $this->patch(route('tasks.complete', $task))->assertRedirect(route('tasks.index'));

    $next = $user->tasks()->where('occurrence_number', 2)->sole();
    expect($next->scheduled_date->toDateString())->toBe('2027-02-28');
});

it('continues a recurring series after canceling one occurrence and can end the series', function () {
    CarbonImmutable::setTestNow('2026-12-04 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $task = createRecurringTaskFor($user, $pet, 'weekly', '2026-12-04');
    $this->actingAs($user);

    $this->patch(route('tasks.cancel', $task))->assertRedirect(route('tasks.index'));

    expect($task->fresh()->status)->toBe(TaskStatus::Canceled);
    $next = $user->tasks()->where('occurrence_number', 2)->sole();
    expect($next->scheduled_date->toDateString())->toBe('2026-12-11');

    $series = TaskSeries::findOrFail($task->task_series_id);
    $this->patch(route('task-series.end', $series))->assertRedirect();
    expect($series->fresh()->isActive())->toBeFalse();

    $this->patch(route('tasks.complete', $next))->assertRedirect(route('tasks.index'));
    expect($user->tasks()->count())->toBe(2);
});

it('ends pet recurring series on archive and preserves tasks across resolution and restoration', function () {
    CarbonImmutable::setTestNow('2026-12-10 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $completedTask = createRecurringTaskFor($user, $pet, 'daily', '2026-12-10', '09:00:00');
    $this->actingAs($user);

    $this->patch(route('tasks.complete', $completedTask))->assertRedirect(route('tasks.index'));

    $completedSeriesId = $completedTask->task_series_id;
    $pendingTask = $user->tasks()
        ->where('task_series_id', $completedSeriesId)
        ->where('occurrence_number', 2)
        ->sole();
    $canceledTask = createRecurringTaskFor($user, $pet, 'weekly', '2026-12-10');
    $oneTimeTask = createTaskFor($user, $pet, ['title' => 'Consulta única']);
    $canceledSeriesId = $canceledTask->task_series_id;
    $originalTaskIds = $user->tasks()->orderBy('id')->pluck('id')->all();

    $this->delete(route('pets.destroy', $pet))->assertRedirect(route('pets.index'));

    expect(TaskSeries::findOrFail($completedSeriesId)->isActive())->toBeFalse()
        ->and(TaskSeries::findOrFail($canceledSeriesId)->isActive())->toBeFalse()
        ->and($user->tasks()->orderBy('id')->pluck('id')->all())->toBe($originalTaskIds);

    $this->get(route('tasks.edit', $oneTimeTask))->assertForbidden();
    $this->put(route('tasks.update', $oneTimeTask), [
        'title' => 'Tentar editar pet arquivado',
        'description' => '',
        'scheduled_date' => '2026-12-10',
        'scheduled_time' => '',
    ])->assertForbidden();

    expect($oneTimeTask->fresh()->title)->toBe('Consulta única');

    $this->patch(route('tasks.cancel', $canceledTask))->assertRedirect(route('tasks.index'));

    expect($canceledTask->fresh()->status)->toBe(TaskStatus::Canceled)
        ->and($oneTimeTask->fresh()->status)->toBe(TaskStatus::Pending)
        ->and($oneTimeTask->fresh()->task_series_id)->toBeNull()
        ->and($user->tasks()->orderBy('id')->pluck('id')->all())->toBe($originalTaskIds);

    $this->patch(route('pets.restore', $pet->getKey()))->assertRedirect(route('pets.index'));

    expect($pet->fresh()->trashed())->toBeFalse()
        ->and(TaskSeries::findOrFail($completedSeriesId)->isActive())->toBeFalse()
        ->and(TaskSeries::findOrFail($canceledSeriesId)->isActive())->toBeFalse()
        ->and($user->tasks()->orderBy('id')->pluck('id')->all())->toBe($originalTaskIds);

    $this->patch(route('tasks.complete', $pendingTask))->assertRedirect(route('tasks.index'));

    expect($pendingTask->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($user->tasks()->orderBy('id')->pluck('id')->all())->toBe($originalTaskIds);
});

it('does not expose mismatched pet or series data in task reads', function () {
    CarbonImmutable::setTestNow('2026-12-11 10:00:00');
    $owner = User::factory()->create();
    $ownerPet = $owner->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $anotherOwnerPet = $owner->pets()->create([
        'name' => 'Tico',
        'species' => 'dog',
    ]);
    $other = User::factory()->create();
    $otherPet = $other->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
    ]);
    $foreignSeries = $other->taskSeries()->create([
        'pet_id' => $ownerPet->id,
        'title' => 'Série de outro usuário',
        'frequency' => 'weekly',
        'start_date' => '2026-12-11',
    ]);
    $mismatchedPetSeries = $owner->taskSeries()->create([
        'pet_id' => $anotherOwnerPet->id,
        'title' => 'Série de outro pet',
        'frequency' => 'daily',
        'start_date' => '2026-12-11',
    ]);
    $taskWithForeignPet = createTaskFor($owner, $otherPet, [
        'scheduled_date' => '2026-12-11',
    ]);
    $taskWithForeignSeries = createTaskFor($owner, $ownerPet, [
        'task_series_id' => $foreignSeries->id,
        'occurrence_number' => 1,
        'scheduled_date' => '2026-12-11',
    ]);
    $taskWithMismatchedPetSeries = createTaskFor($owner, $ownerPet, [
        'task_series_id' => $mismatchedPetSeries->id,
        'occurrence_number' => 1,
        'scheduled_date' => '2026-12-11',
    ]);
    $this->actingAs($owner);

    $this->get(route('tasks.show', $taskWithForeignPet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('task.pet_id', null)
            ->where('task.pet_name', 'Pet indisponível')
            ->where('task.series_id', null)
            ->where('task.series_frequency', null)
            ->where('task.series_frequency_label', null)
            ->where('task.series_active', false)
            ->where('task.occurrence_number', null));

    $this->get(route('tasks.show', $taskWithForeignSeries))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('task.pet_id', $ownerPet->id)
            ->where('task.pet_name', 'Rex')
            ->where('task.series_id', null)
            ->where('task.series_frequency', null)
            ->where('task.series_frequency_label', null)
            ->where('task.series_active', false)
            ->where('task.occurrence_number', null));

    $this->get(route('tasks.show', $taskWithMismatchedPetSeries))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('task.pet_id', $ownerPet->id)
            ->where('task.pet_name', 'Rex')
            ->where('task.series_id', null)
            ->where('task.series_frequency', null)
            ->where('task.series_frequency_label', null)
            ->where('task.series_active', false)
            ->where('task.occurrence_number', null));

    $response = $this->getJson(route('api.task-progress.index', [
        'from' => '2026-12-11',
        'to' => '2026-12-11',
    ]))->assertOk();
    $history = collect($response->json('history.data'))->keyBy('id');
    $foreignPetTaskData = $history->get($taskWithForeignPet->id);
    $foreignUserSeriesTaskData = $history->get($taskWithForeignSeries->id);
    $mismatchedPetSeriesTaskData = $history->get($taskWithMismatchedPetSeries->id);

    expect($foreignPetTaskData['pet_id'])->toBeNull()
        ->and($foreignPetTaskData['pet_name'])->toBe('Pet indisponível')
        ->and($foreignPetTaskData['pet_archived'])->toBeNull()
        ->and($foreignPetTaskData['series_id'])->toBeNull()
        ->and($foreignPetTaskData['series_frequency'])->toBeNull()
        ->and($foreignPetTaskData['occurrence_number'])->toBeNull()
        ->and($foreignUserSeriesTaskData['pet_id'])->toBe($ownerPet->id)
        ->and($foreignUserSeriesTaskData['pet_name'])->toBe('Rex')
        ->and($foreignUserSeriesTaskData['series_id'])->toBeNull()
        ->and($foreignUserSeriesTaskData['series_frequency'])->toBeNull()
        ->and($foreignUserSeriesTaskData['occurrence_number'])->toBeNull()
        ->and($mismatchedPetSeriesTaskData['pet_id'])->toBe($ownerPet->id)
        ->and($mismatchedPetSeriesTaskData['pet_name'])->toBe('Rex')
        ->and($mismatchedPetSeriesTaskData['series_id'])->toBeNull()
        ->and($mismatchedPetSeriesTaskData['series_frequency'])->toBeNull()
        ->and($mismatchedPetSeriesTaskData['occurrence_number'])->toBeNull();

    expect($response->getContent())->not->toContain('Luna')
        ->and($response->getContent())->not->toContain('weekly')
        ->and($response->getContent())->not->toContain('daily');

    CarbonImmutable::setTestNow();
});

it('edits only the current occurrence and preserves the series template for the next one', function () {
    CarbonImmutable::setTestNow('2026-12-04 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
    ]);
    $task = createRecurringTaskFor($user, $pet, 'weekly', '2026-12-04');
    $this->actingAs($user);

    $this->put(route('tasks.update', $task), [
        'title' => 'Banho especial',
        'description' => 'Somente nesta vez.',
        'scheduled_date' => '2026-12-06',
        'scheduled_time' => '',
    ])->assertRedirect(route('tasks.show', $task));

    $this->patch(route('tasks.complete', $task))->assertRedirect(route('tasks.index'));

    $next = $user->tasks()->where('occurrence_number', 2)->sole();
    expect($next->title)->toBe('Dar banho')
        ->and($next->description)->toBe('Usar shampoo neutro.')
        ->and($next->scheduled_date->toDateString())->toBe('2026-12-11');
});

it('isolates task details, updates, completion and filters by user', function () {
    $owner = User::factory()->create();
    $ownerPet = $owner->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $task = createTaskFor($owner, $ownerPet);
    $other = User::factory()->create();
    $otherPet = $other->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
    ]);
    createTaskFor($other, $otherPet);
    $this->actingAs($other);

    $this->get(route('tasks.show', $task))->assertNotFound();
    $this->put(route('tasks.update', $task), [
        'title' => 'Alteração indevida',
        'scheduled_date' => now()->toDateString(),
        'scheduled_time' => '',
    ])->assertNotFound();
    $this->patch(route('tasks.complete', $task))->assertNotFound();

    $this->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->where('tasks.data.0.pet_name', 'Luna')
            ->missing('tasks.data.1'));
});

it('returns not found and preserves task data when a recurring ownership chain is inconsistent', function () {
    $owner = User::factory()->create();
    $ownerPet = $owner->pets()->create([
        'name' => 'Rex',
        'species' => 'dog',
    ]);
    $other = User::factory()->create();
    $otherPet = $other->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
    ]);
    $otherTask = createRecurringTaskFor($other, $otherPet, 'weekly', '2026-12-10');
    $taskWithOtherUsersSeries = createTaskFor($owner, $ownerPet, [
        'task_series_id' => $otherTask->task_series_id,
        'occurrence_number' => 2,
    ]);
    $taskWithOtherUsersPet = createRecurringTaskFor($owner, $otherPet, 'daily', '2026-12-10');
    $oneTimeTaskWithOtherUsersPet = createTaskFor($owner, $otherPet, ['title' => 'Tarefa isolada']);
    $ownerTaskCount = $owner->tasks()->count();
    $otherTaskCount = $other->tasks()->count();
    $otherSeriesTaskCount = $other->taskSeries()->firstOrFail()->tasks()->count();
    $ownerForeignPetSeriesTaskCount = $owner->taskSeries()->where('pet_id', $otherPet->id)->firstOrFail()->tasks()->count();
    $this->actingAs($owner);

    $this->patch(route('tasks.complete', $taskWithOtherUsersSeries))->assertNotFound();
    $this->patch(route('tasks.complete', $taskWithOtherUsersPet))->assertNotFound();
    $this->patch(route('tasks.complete', $oneTimeTaskWithOtherUsersPet))->assertNotFound();

    expect($taskWithOtherUsersSeries->fresh()->status)->toBe(TaskStatus::Pending)
        ->and($taskWithOtherUsersPet->fresh()->status)->toBe(TaskStatus::Pending)
        ->and($oneTimeTaskWithOtherUsersPet->fresh()->status)->toBe(TaskStatus::Pending)
        ->and($owner->tasks()->count())->toBe($ownerTaskCount)
        ->and($other->tasks()->count())->toBe($otherTaskCount)
        ->and($other->taskSeries()->firstOrFail()->tasks()->count())->toBe($otherSeriesTaskCount)
        ->and($owner->taskSeries()->where('pet_id', $otherPet->id)->firstOrFail()->tasks()->count())
        ->toBe($ownerForeignPetSeriesTaskCount);
});

it('filters tasks by pet, date and overdue status', function () {
    CarbonImmutable::setTestNow('2026-12-04 10:00:00');
    $user = User::factory()->create();
    $pet = $user->pets()->create([
        'name' => 'Mimi',
        'species' => 'cat',
    ]);
    $overdue = createTaskFor($user, $pet, [
        'scheduled_date' => '2026-12-03',
        'scheduled_time' => null,
    ]);
    createTaskFor($user, $pet, [
        'title' => 'A tarefa de hoje',
        'scheduled_date' => '2026-12-04',
        'scheduled_time' => '11:00:00',
    ]);
    $this->actingAs($user);

    $this->get(route('tasks.index', ['pet_id' => $pet->id, 'date' => '2026-12-03']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.data.0.id', $overdue->id)
            ->where('filters.date', '2026-12-03'));

    $this->get(route('tasks.index', ['status' => 'overdue']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.data.0.id', $overdue->id)
            ->where('tasks.data.0.is_overdue', true));
});
