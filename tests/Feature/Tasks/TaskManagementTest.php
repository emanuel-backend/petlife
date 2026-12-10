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
