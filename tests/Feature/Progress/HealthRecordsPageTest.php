<?php

use App\Models\Pet;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createHealthRecordsPagePet(User $owner): Pet
{
    return $owner->pets()->create([
        'name' => 'Luna',
        'species' => 'cat',
        'birth_date' => null,
        'sex' => null,
        'weight' => null,
        'photo_path' => null,
        'notes' => null,
    ]);
}

it('renders the health history page with only the pet display data', function () {
    $owner = User::factory()->create();
    $pet = createHealthRecordsPagePet($owner);

    $this->actingAs($owner)
        ->get(route('pets.health-records.index', $pet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HealthRecords/Index')
            ->where('pet.id', $pet->id)
            ->where('pet.name', 'Luna')
            ->where('pet.archived', false)
            ->missing('pet.user_id'));
});

it('allows owners to consult the health history of archived pets', function () {
    $owner = User::factory()->create();
    $pet = createHealthRecordsPagePet($owner);
    $pet->delete();

    $this->actingAs($owner)
        ->get(route('pets.health-records.index', $pet->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HealthRecords/Index')
            ->where('pet.archived', true));
});

it('does not render a pet health history page to another user', function () {
    $ownerPet = createHealthRecordsPagePet(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('pets.health-records.index', $ownerPet->id))
        ->assertNotFound();
});

it('requires authentication to open the health history page', function () {
    $pet = createHealthRecordsPagePet(User::factory()->create());

    $this->get(route('pets.health-records.index', $pet))
        ->assertRedirect(route('login'));
});
