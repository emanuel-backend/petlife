<?php

use App\Models\Pet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function petDevelopmentApiCases(): array
{
    return [
        'milestone' => [
            'path' => 'milestones',
            'relation' => 'milestones',
            'table' => 'pet_milestones',
            'date_field' => 'occurred_at',
            'payload' => [
                'title' => 'Primeiro passeio',
                'occurred_at' => '2020-03-10',
                'description' => 'Explorou o parque pela primeira vez.',
            ],
            'updated' => [
                'title' => 'Primeira viagem',
                'occurred_at' => '2020-03-11',
                'description' => null,
            ],
            'invalid' => [
                'title' => '',
                'occurred_at' => '2020-03-10',
                'description' => 'Descrição inválida.',
            ],
            'invalid_field' => 'title',
            'assert_field' => 'title',
            'assert_value' => 'Primeira viagem',
        ],
        'development record' => [
            'path' => 'development-records',
            'relation' => 'developmentRecords',
            'table' => 'pet_development_records',
            'date_field' => 'observed_at',
            'payload' => [
                'title' => 'Interação social',
                'description' => 'Começou a brincar com outros cães.',
                'observed_at' => '2020-03-10',
            ],
            'updated' => [
                'title' => null,
                'description' => 'Demonstra mais confiança em ambientes novos.',
                'observed_at' => '2020-03-11',
            ],
            'invalid' => [
                'title' => 'Interação social',
                'description' => '',
                'observed_at' => '2020-03-10',
            ],
            'invalid_field' => 'description',
            'assert_field' => 'description',
            'assert_value' => 'Demonstra mais confiança em ambientes novos.',
        ],
    ];
}

function createPetDevelopmentApiPet(User $owner): Pet
{
    return $owner->pets()->create([
        'name' => 'Pet em desenvolvimento',
        'species' => 'dog',
        'birth_date' => null,
        'sex' => null,
        'weight' => null,
        'photo_path' => null,
        'notes' => null,
    ]);
}

it('creates the development tables with date indexes and cascading pet foreign keys', function () {
    foreach (petDevelopmentApiCases() as $case) {
        expect(Schema::hasColumns($case['table'], [
            'id',
            'pet_id',
            'title',
            'description',
            $case['date_field'],
            'created_at',
            'updated_at',
        ]))->toBeTrue()
            ->and(Schema::hasColumn($case['table'], 'deleted_at'))->toBeFalse();

        $indexes = Schema::getIndexes($case['table']);

        expect(collect($indexes)->contains(
            fn (array $index): bool => $index['columns'] === ['pet_id', $case['date_field']],
        ))->toBeTrue();

        $foreignKeys = DB::select("PRAGMA foreign_key_list(\"{$case['table']}\")");

        expect(collect($foreignKeys)->contains(
            fn (object $foreignKey): bool => $foreignKey->from === 'pet_id'
                && strtolower($foreignKey->on_delete) === 'cascade',
        ))->toBeTrue();

        $columns = collect(DB::select("PRAGMA table_info(\"{$case['table']}\")"))->keyBy('name');
        $titleIsNullable = $case['table'] === 'pet_development_records';

        expect((bool) $columns['title']->notnull)->toBe(! $titleIsNullable)
            ->and((bool) $columns[$case['date_field']]->notnull)->toBeTrue()
            ->and((bool) $columns['description']->notnull)->toBe($titleIsNullable);
    }

    expect(Schema::getColumnType('pet_milestones', 'title'))->toBe('varchar')
        ->and(Schema::getColumnType('pet_milestones', 'occurred_at'))->toBe('date')
        ->and(Schema::getColumnType('pet_development_records', 'title'))->toBe('varchar')
        ->and(Schema::getColumnType('pet_development_records', 'description'))->toBe('text')
        ->and(Schema::getColumnType('pet_development_records', 'observed_at'))->toBe('date');
});

it('connects each development resource to its pet', function () {
    $pet = createPetDevelopmentApiPet(User::factory()->create());

    $milestone = $pet->milestones()->create(petDevelopmentApiCases()['milestone']['payload']);
    $record = $pet->developmentRecords()->create(petDevelopmentApiCases()['development record']['payload']);

    expect($pet->milestones()->first()->is($milestone))->toBeTrue()
        ->and($milestone->pet->is($pet))->toBeTrue()
        ->and($pet->developmentRecords()->first()->is($record))->toBeTrue()
        ->and($record->pet->is($pet))->toBeTrue();
});

it('supports JSON CRUD for pet development resources', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";

    $this->actingAs($owner)
        ->getJson($collectionUrl)
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $created = $this->postJson($collectionUrl, $case['payload'])
        ->assertCreated()
        ->assertJsonPath('data.pet_id', $pet->id)
        ->assertJsonPath("data.{$case['date_field']}", $case['payload'][$case['date_field']])
        ->json('data');

    $this->getJson("{$collectionUrl}/{$created['id']}")
        ->assertOk()
        ->assertJsonPath('data.id', $created['id']);

    $this->putJson("{$collectionUrl}/{$created['id']}", $case['updated'])
        ->assertOk()
        ->assertJsonPath("data.{$case['assert_field']}", $case['assert_value'])
        ->assertJsonPath("data.{$case['date_field']}", $case['updated'][$case['date_field']]);

    $this->deleteJson("{$collectionUrl}/{$created['id']}")
        ->assertNoContent();

    $this->assertDatabaseMissing($case['table'], ['id' => $created['id']]);
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('validates required fields, date format, and description length', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";
    $dateField = $case['date_field'];

    $this->actingAs($owner)
        ->postJson($collectionUrl, $case['invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($case['invalid_field']);

    $invalidDate = $case['payload'];
    $invalidDate[$dateField] = '10/03/2020';

    $this->postJson($collectionUrl, $invalidDate)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($dateField);

    $overlongDescription = $case['payload'];
    $overlongDescription['description'] = str_repeat('a', 5001);

    $this->postJson($collectionUrl, $overlongDescription)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('description');

    $record = $pet->{$case['relation']}()->create($case['payload']);

    $this->putJson("{$collectionUrl}/{$record->id}", $invalidDate)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($dateField);

    $this->putJson("{$collectionUrl}/{$record->id}", $overlongDescription)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('description');
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('paginates 15 records ordered by date then descending id', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";
    $created = [];

    for ($index = 0; $index < 18; $index++) {
        $date = now()->subDays(intdiv($index, 3))->toDateString();
        $payload = $case['payload'];
        $payload[$case['date_field']] = $date;
        $model = $pet->{$case['relation']}()->create($payload);
        $created[] = ['id' => $model->id, 'date' => $date];
    }

    usort($created, fn (array $left, array $right): int => (
        ($right['date'] <=> $left['date']) ?: ($right['id'] <=> $left['id'])
    ));

    $firstPage = $this->actingAs($owner)
        ->getJson($collectionUrl)
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 18)
        ->assertJsonPath('meta.per_page', 15);

    expect(array_column($firstPage->json('data'), 'id'))->toBe(array_column(array_slice($created, 0, 15), 'id'));

    $this->getJson("{$collectionUrl}?page=2")
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.current_page', 2);
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('prevents access to another users or another pets development records', function (string $type, array $case) {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownerPet = createPetDevelopmentApiPet($owner);
    $anotherPet = createPetDevelopmentApiPet($owner);
    $otherUsersPet = createPetDevelopmentApiPet($otherUser);
    $record = $ownerPet->{$case['relation']}()->create($case['payload']);
    $collectionUrl = "/api/pets/{$ownerPet->id}/{$case['path']}";
    $recordUrl = "{$collectionUrl}/{$record->id}";

    $this->actingAs($otherUser)
        ->getJson($collectionUrl)
        ->assertNotFound();

    $this->getJson($recordUrl)->assertNotFound();
    $this->putJson($recordUrl, $case['updated'])->assertNotFound();
    $this->deleteJson($recordUrl)->assertNotFound();

    $nestedUnderOtherPet = "/api/pets/{$anotherPet->id}/{$case['path']}/{$record->id}";

    $this->actingAs($owner)
        ->getJson($nestedUnderOtherPet)
        ->assertNotFound();

    $this->putJson($nestedUnderOtherPet, $case['updated'])->assertNotFound();
    $this->deleteJson($nestedUnderOtherPet)->assertNotFound();

    $this->getJson("/api/pets/{$otherUsersPet->id}/{$case['path']}")
        ->assertNotFound();

    $this->assertDatabaseHas($case['table'], [
        'id' => $record->id,
        'pet_id' => $ownerPet->id,
        'title' => $case['payload']['title'] ?? null,
        'description' => $case['payload']['description'] ?? null,
    ]);
    expect($record->fresh()->{$case['date_field']}->toDateString())
        ->toBe($case['payload'][$case['date_field']]);
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('allows reading archived pets development data but blocks writes', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createPetDevelopmentApiPet($owner);
    $record = $pet->{$case['relation']}()->create($case['payload']);
    $pet->delete();

    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";
    $recordUrl = "{$collectionUrl}/{$record->id}";

    $this->actingAs($owner)
        ->getJson($collectionUrl)
        ->assertOk()
        ->assertJsonPath('data.0.id', $record->id);

    $this->getJson($recordUrl)
        ->assertOk()
        ->assertJsonPath('data.id', $record->id);

    $this->postJson($collectionUrl, $case['payload'])->assertForbidden();
    $this->putJson($recordUrl, $case['updated'])->assertForbidden();
    $this->deleteJson($recordUrl)->assertForbidden();
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('requires session authentication for the development API', function (string $type, array $case) {
    $this->getJson("/api/pets/1/{$case['path']}")
        ->assertUnauthorized();
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));

it('physically deletes development records when their pet is deleted', function (string $type, array $case) {
    $pet = createPetDevelopmentApiPet(User::factory()->create());
    $record = $pet->{$case['relation']}()->create($case['payload']);

    DB::table('pets')->where('id', $pet->id)->delete();

    $this->assertDatabaseMissing($case['table'], ['id' => $record->id]);
})->with(fn (): array => array_map(
    fn (string $type, array $case): array => [$type, $case],
    array_keys(petDevelopmentApiCases()),
    array_values(petDevelopmentApiCases()),
));
