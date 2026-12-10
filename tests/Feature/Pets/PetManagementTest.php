<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function validPetData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Mimi',
        'species' => 'cat',
        'breed' => 'SRD',
        'birth_date' => '2022-05-10',
        'sex' => 'female',
        'weight' => '4.25',
        'notes' => 'Gosta de brincar.',
    ], $overrides);
}

it('requires authentication for Pet pages and actions', function () {
    $this->get(route('pets.index'))->assertRedirect(route('login'));
    $this->get(route('pets.create'))->assertRedirect(route('login'));
    $this->post(route('pets.store'), validPetData())->assertRedirect(route('login'));
});

it('creates and displays a pet owned by the authenticated user', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('pets.store'), validPetData())
        ->assertRedirect();

    $pet = $user->pets()->sole();

    $this->assertDatabaseHas('pets', [
        'id' => $pet->id,
        'user_id' => $user->id,
        'name' => 'Mimi',
        'species' => 'cat',
        'weight' => '4.25',
    ]);

    $this->get(route('pets.show', $pet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pets/Show')
            ->where('pet.id', $pet->id)
            ->where('pet.name', 'Mimi')
            ->where('pet.species_label', 'Gato')
            ->missing('pet.user_id'));

    $this->get(route('pets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pets/Index')
            ->where('pets.data.0.name', 'Mimi')
            ->where('archived', false));
});

it('validates required fields and rejects unsupported species and future birth dates', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('pets.store'), validPetData([
        'name' => '',
        'species' => 'dragon',
        'birth_date' => now()->addDay()->toDateString(),
    ]))->assertSessionHasErrors(['name', 'species', 'birth_date']);
});

it('updates a pet and archives and restores it without deleting its record', function () {
    $user = User::factory()->create();
    $pet = $user->pets()->create(validPetData());
    $this->actingAs($user);

    $this->put(route('pets.update', $pet), validPetData([
        'name' => 'Mimi Luna',
        'weight' => '4.50',
    ]))->assertRedirect(route('pets.show', $pet));

    expect($pet->fresh()->name)->toBe('Mimi Luna')
        ->and($pet->fresh()->weight)->toBe('4.50')
        ->and($pet->weightRecords()->count())->toBe(0);

    $this->delete(route('pets.destroy', $pet))->assertRedirect(route('pets.index'));
    expect($pet->fresh()->trashed())->toBeTrue();
    $this->assertSoftDeleted('pets', ['id' => $pet->id]);

    $this->get(route('pets.index', ['archived' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pets/Index')
            ->where('archived', true)
            ->where('pets.data.0.id', $pet->id));

    $this->patch(route('pets.restore', $pet->id))->assertRedirect(route('pets.index'));
    expect($pet->fresh()->trashed())->toBeFalse();
    $this->assertDatabaseHas('pets', [
        'id' => $pet->id,
        'deleted_at' => null,
    ]);
});

it('returns not found when another user tries to access or change a pet', function () {
    $owner = User::factory()->create();
    $pet = $owner->pets()->create(validPetData());
    $this->actingAs(User::factory()->create());

    $this->get(route('pets.show', $pet))->assertNotFound();
    $this->get(route('pets.edit', $pet))->assertNotFound();
    $this->put(route('pets.update', $pet), validPetData(['name' => 'Stolen']))->assertNotFound();
    $this->delete(route('pets.destroy', $pet))->assertNotFound();

    expect($pet->fresh()->name)->toBe('Mimi')
        ->and($pet->fresh()->trashed())->toBeFalse();
});

it('allows the owner to view an archived pet while hiding it from other users', function () {
    $owner = User::factory()->create();
    $pet = $owner->pets()->create(validPetData());
    $this->actingAs($owner);

    $this->delete(route('pets.destroy', $pet))->assertRedirect(route('pets.index'));
    $archivedPet = $pet->fresh();

    $this->get(route('pets.show', $pet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pets/Show')
            ->where('pet.id', $pet->id)
            ->where('pet.deleted_at', $archivedPet->deleted_at->toISOString()));

    $this->actingAs(User::factory()->create());
    $this->get(route('pets.show', $pet))->assertNotFound();
});

it('allows owners to view and restore archived pets but denies update and delete', function () {
    $owner = User::factory()->create();
    $pet = $owner->pets()->create(validPetData());
    $pet->delete();

    expect($owner->can('view', $pet))->toBeTrue()
        ->and($owner->can('restore', $pet))->toBeTrue()
        ->and($owner->can('update', $pet))->toBeFalse()
        ->and($owner->can('delete', $pet))->toBeFalse();
});

it('stores photos privately, authorizes photo access, and removes replaced photos', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $this->post(route('pets.store'), validPetData([
        'photo' => UploadedFile::fake()->image('mimi.png'),
    ]))->assertRedirect();

    $pet = $owner->pets()->sole();
    $oldPhotoPath = $pet->photo_path;
    Storage::disk('local')->assertExists($oldPhotoPath);
    $this->get(route('pets.photo', $pet))->assertOk()->assertHeader('content-type', 'image/png');

    $this->actingAs(User::factory()->create());
    $this->get(route('pets.photo', $pet))->assertNotFound();

    $this->actingAs($owner);
    $this->put(route('pets.update', $pet), validPetData([
        'photo' => UploadedFile::fake()->image('mimi-new.png'),
    ]))->assertRedirect(route('pets.show', $pet));

    $newPhotoPath = $pet->fresh()->photo_path;
    expect($newPhotoPath)->not->toBe($oldPhotoPath);
    Storage::disk('local')->assertMissing($oldPhotoPath);
    Storage::disk('local')->assertExists($newPhotoPath);
});
