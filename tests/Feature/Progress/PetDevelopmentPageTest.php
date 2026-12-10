<?php

use App\Models\Pet;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createPetDevelopmentPagePet(User $owner): Pet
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

it('renders the pet development page with only the pet display data', function () {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentPagePet($owner);

    $this->actingAs($owner)
        ->get(route('pets.development.index', $pet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PetDevelopment/Index')
            ->where('pet.id', $pet->id)
            ->where('pet.name', 'Luna')
            ->where('pet.archived', false)
            ->missing('pet.user_id'));
});

it('allows owners to consult the development page of archived pets', function () {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentPagePet($owner);
    $pet->delete();

    $this->actingAs($owner)
        ->get(route('pets.development.index', $pet->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PetDevelopment/Index')
            ->where('pet.archived', true));
});

it('does not render a pet development page to another user', function () {
    $pet = createPetDevelopmentPagePet(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('pets.development.index', $pet->id))
        ->assertNotFound();
});

it('requires authentication to open the pet development page', function () {
    $pet = createPetDevelopmentPagePet(User::factory()->create());

    $this->get(route('pets.development.index', $pet))
        ->assertRedirect(route('login'));
});
