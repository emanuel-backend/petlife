<?php

use App\Models\Pet;
use App\Models\User;
use App\Modules\Progress\HealthRecords\Actions\SynchronizePetWeight;
use Illuminate\Support\Facades\DB;

function healthRecordApiCases(): array
{
    return [
        'weight' => [
            'path' => 'weight-records',
            'relation' => 'weightRecords',
            'payload' => [
                'weight' => '12.34',
                'measured_at' => '2026-11-20',
                'notes' => 'Medição de rotina.',
            ],
            'updated' => [
                'weight' => '13.50',
                'measured_at' => '2026-11-21',
                'notes' => 'Nova medição.',
            ],
            'invalid' => ['weight' => '0', 'measured_at' => '2026-11-20'],
            'invalid_field' => 'weight',
            'assert_field' => 'weight',
            'assert_value' => '13.50',
        ],
        'vaccination' => [
            'path' => 'vaccination-records',
            'relation' => 'vaccinationRecords',
            'payload' => [
                'vaccine_name' => 'Antirrábica',
                'applied_at' => '2026-10-10',
                'next_due_at' => '2027-10-10',
                'professional' => 'Dra. Ana',
                'notes' => 'Dose anual.',
            ],
            'updated' => [
                'vaccine_name' => 'V8',
                'applied_at' => '2026-10-11',
                'next_due_at' => null,
                'professional' => null,
                'notes' => null,
            ],
            'invalid' => ['vaccine_name' => '', 'applied_at' => '2026-10-10'],
            'invalid_field' => 'vaccine_name',
            'assert_field' => 'vaccine_name',
            'assert_value' => 'V8',
        ],
        'veterinary visit' => [
            'path' => 'veterinary-visits',
            'relation' => 'veterinaryVisits',
            'payload' => [
                'visited_at' => '2026-09-10',
                'clinic' => 'Clínica Pet',
                'professional' => 'Dr. João',
                'reason' => 'Consulta de rotina',
                'notes' => 'Orientações.',
            ],
            'updated' => [
                'visited_at' => '2026-09-11',
                'clinic' => null,
                'professional' => 'Dra. Maria',
                'reason' => 'Retorno',
                'notes' => null,
            ],
            'invalid' => ['visited_at' => 'invalid-date'],
            'invalid_field' => 'visited_at',
            'assert_field' => 'professional',
            'assert_value' => 'Dra. Maria',
        ],
        'medication' => [
            'path' => 'medication-records',
            'relation' => 'medicationRecords',
            'payload' => [
                'medication_name' => 'Medicamento A',
                'instructions' => 'Conforme orientação profissional.',
                'started_at' => '2026-08-01',
                'ended_at' => '2026-08-05',
                'notes' => 'Tratamento registrado.',
            ],
            'updated' => [
                'medication_name' => 'Medicamento B',
                'instructions' => null,
                'started_at' => '2026-08-02',
                'ended_at' => null,
                'notes' => null,
            ],
            'invalid' => ['medication_name' => '', 'started_at' => '2026-08-01'],
            'invalid_field' => 'medication_name',
            'assert_field' => 'medication_name',
            'assert_value' => 'Medicamento B',
        ],
        'health observation' => [
            'path' => 'health-observations',
            'relation' => 'healthObservations',
            'payload' => [
                'title' => 'Apetite',
                'description' => 'Observação registrada pelo tutor.',
                'observed_at' => '2026-07-01',
            ],
            'updated' => [
                'title' => 'Energia',
                'description' => 'Mais ativo hoje.',
                'observed_at' => '2026-07-02',
            ],
            'invalid' => [
                'title' => 'Apetite',
                'description' => '',
                'observed_at' => '2026-07-01',
            ],
            'invalid_field' => 'description',
            'assert_field' => 'title',
            'assert_value' => 'Energia',
        ],
    ];
}

function healthRecordApiData(): array
{
    $cases = healthRecordApiCases();

    return array_map(
        fn (string $type, array $case): array => [$type, $case],
        array_keys($cases),
        array_values($cases),
    );
}

function createHealthRecordApiPet(User $owner): Pet
{
    return $owner->pets()->create([
        'name' => 'Pet API',
        'species' => 'dog',
        'birth_date' => null,
        'sex' => null,
        'weight' => null,
        'photo_path' => null,
        'notes' => null,
    ]);
}

it('supports JSON CRUD for all health record types', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";

    $this->actingAs($owner)
        ->getJson($collectionUrl)
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $created = $this->postJson($collectionUrl, $case['payload'])
        ->assertCreated()
        ->assertJsonPath('data.pet_id', $pet->id)
        ->json('data');

    $this->getJson("{$collectionUrl}/{$created['id']}")
        ->assertOk()
        ->assertJsonPath('data.id', $created['id']);

    $this->putJson("{$collectionUrl}/{$created['id']}", $case['updated'])
        ->assertOk()
        ->assertJsonPath("data.{$case['assert_field']}", $case['assert_value']);

    $this->deleteJson("{$collectionUrl}/{$created['id']}")
        ->assertNoContent();

    $this->assertDatabaseMissing($pet->{$case['relation']}()->getRelated()->getTable(), [
        'id' => $created['id'],
    ]);
})->with(fn () => healthRecordApiData());

it('rejects invalid data on create and update for each health record type', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";

    $this->actingAs($owner)
        ->postJson($collectionUrl, $case['invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($case['invalid_field']);

    $record = $pet->{$case['relation']}()->create($case['payload']);

    $this->putJson("{$collectionUrl}/{$record->id}", $case['invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($case['invalid_field']);
})->with(fn () => healthRecordApiData());

it('rejects medication and vaccination dates before their reference dates', function () {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $this->actingAs($owner);

    $medicationUrl = "/api/pets/{$pet->id}/medication-records";
    $invalidMedication = [
        'medication_name' => 'Medicamento',
        'started_at' => '2026-08-05',
        'ended_at' => '2026-08-04',
    ];

    $this->postJson($medicationUrl, $invalidMedication)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ended_at');

    $medication = $pet->medicationRecords()->create([
        'medication_name' => 'Medicamento',
        'started_at' => '2026-08-01',
        'ended_at' => '2026-08-05',
    ]);

    $this->putJson("{$medicationUrl}/{$medication->id}", $invalidMedication)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ended_at');

    $vaccinationUrl = "/api/pets/{$pet->id}/vaccination-records";
    $invalidVaccination = [
        'vaccine_name' => 'Antirrábica',
        'applied_at' => '2026-08-05',
        'next_due_at' => '2026-08-04',
    ];

    $this->postJson($vaccinationUrl, $invalidVaccination)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('next_due_at');

    $vaccination = $pet->vaccinationRecords()->create([
        'vaccine_name' => 'Antirrábica',
        'applied_at' => '2026-08-01',
        'next_due_at' => '2027-08-01',
    ]);

    $this->putJson("{$vaccinationUrl}/{$vaccination->id}", $invalidVaccination)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('next_due_at');

    expect($medication->fresh()->ended_at->toDateString())->toBe('2026-08-05')
        ->and($vaccination->fresh()->next_due_at->toDateString())->toBe('2027-08-01');
});

it('prevents users from reading or mutating another user health records', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownerPet = createHealthRecordApiPet($owner);
    $otherPet = createHealthRecordApiPet($otherUser);
    $record = $ownerPet->weightRecords()->create([
        'weight' => '8.00',
        'measured_at' => '2026-11-01',
    ]);

    $otherCollectionUrl = "/api/pets/{$ownerPet->id}/weight-records";
    $otherRecordUrl = "{$otherCollectionUrl}/{$record->id}";
    $misnestedRecordUrl = "/api/pets/{$otherPet->id}/weight-records/{$record->id}";

    $this->actingAs($otherUser)
        ->getJson($otherCollectionUrl)
        ->assertNotFound();

    $this->getJson($otherRecordUrl)->assertNotFound();
    $this->putJson($otherRecordUrl, [
        'weight' => '9.00',
        'measured_at' => '2026-11-02',
    ])->assertNotFound();
    $this->deleteJson($otherRecordUrl)->assertNotFound();
    $this->getJson($misnestedRecordUrl)->assertNotFound();
});

it('allows archived pets health records to be read but not changed', function (string $type, array $case) {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $record = $pet->{$case['relation']}()->create($case['payload']);
    $pet->delete();

    $collectionUrl = "/api/pets/{$pet->id}/{$case['path']}";
    $recordUrl = "{$collectionUrl}/{$record->id}";

    $this->actingAs($owner)
        ->getJson($collectionUrl)
        ->assertOk()
        ->assertJsonPath('data.0.id', $record->id);

    $this->getJson($recordUrl)->assertOk()->assertJsonPath('data.id', $record->id);
    $this->postJson($collectionUrl, $case['payload'])->assertForbidden();
    $this->putJson($recordUrl, $case['updated'])->assertForbidden();
    $this->deleteJson($recordUrl)->assertForbidden();
})->with(fn () => healthRecordApiData());

it('requires authentication for the health records API', function () {
    $pet = createHealthRecordApiPet(User::factory()->create());

    $this->getJson("/api/pets/{$pet->id}/weight-records")->assertUnauthorized();
});

it('keeps the pet weight summary synchronized through the API', function () {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $collectionUrl = "/api/pets/{$pet->id}/weight-records";

    $created = $this->actingAs($owner)
        ->postJson($collectionUrl, [
            'weight' => '11.25',
            'measured_at' => '2026-11-01',
        ])
        ->assertCreated()
        ->json('data');

    expect($pet->fresh()->weight)->toBe('11.25');

    $this->putJson("{$collectionUrl}/{$created['id']}", [
        'weight' => '12.30',
        'measured_at' => '2026-11-02',
    ])->assertOk();

    expect($pet->fresh()->weight)->toBe('12.30');

    $this->deleteJson("{$collectionUrl}/{$created['id']}")->assertNoContent();

    expect($pet->fresh()->weight)->toBeNull();
});

it('mutates weight records and synchronizes the summary within the pet transaction', function () {
    $owner = User::factory()->create();
    $pet = createHealthRecordApiPet($owner);
    $originalRecord = $pet->weightRecords()->create([
        'weight' => '10.00',
        'measured_at' => '2026-11-01',
    ]);
    $baseTransactionLevel = DB::transactionLevel();
    $transactionLevels = [];

    $synchronizer = mock(SynchronizePetWeight::class);
    $synchronizer->shouldReceive('execute')
        ->times(3)
        ->with($pet->id)
        ->andReturnUsing(function (int $petId) use (&$transactionLevels): void {
            $transactionLevels[] = DB::transactionLevel();
            (new SynchronizePetWeight)->execute($petId);
        });
    $this->instance(SynchronizePetWeight::class, $synchronizer);

    $collectionUrl = "/api/pets/{$pet->id}/weight-records";
    $created = $this->actingAs($owner)
        ->postJson($collectionUrl, [
            'weight' => '11.00',
            'measured_at' => '2026-11-02',
        ])
        ->assertCreated()
        ->json('data');

    expect($pet->fresh()->weight)->toBe('11.00');

    $this->putJson("{$collectionUrl}/{$created['id']}", [
        'weight' => '12.00',
        'measured_at' => '2026-11-03',
    ])->assertOk();

    expect($pet->fresh()->weight)->toBe('12.00');

    $this->deleteJson("{$collectionUrl}/{$created['id']}")->assertNoContent();

    expect($transactionLevels)->toBe([
        $baseTransactionLevel + 1,
        $baseTransactionLevel + 1,
        $baseTransactionLevel + 1,
    ])->and($pet->fresh()->weight)->toBe('10.00')
        ->and($originalRecord->fresh())->not->toBeNull();
});
