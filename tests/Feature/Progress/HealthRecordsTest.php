<?php

use App\Models\Pet;
use App\Models\User;
use App\Modules\Progress\HealthRecords\Models\PetHealthObservation;
use App\Modules\Progress\HealthRecords\Models\PetMedicationRecord;
use App\Modules\Progress\HealthRecords\Models\PetVaccinationRecord;
use App\Modules\Progress\HealthRecords\Models\PetVeterinaryVisit;
use App\Modules\Progress\HealthRecords\Models\PetWeightRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

function createProgressPet(array $attributes = []): Pet
{
    $user = User::factory()->create();

    return $user->pets()->create(array_merge([
        'name' => 'Pet de teste',
        'species' => 'dog',
        'birth_date' => null,
        'sex' => null,
        'weight' => null,
        'photo_path' => null,
        'notes' => null,
    ], $attributes));
}

it('stores each health record type through its pet relationship', function () {
    $pet = createProgressPet();

    $weight = $pet->weightRecords()->create([
        'weight' => '12.34',
        'measured_at' => '2026-11-20',
        'notes' => 'Medição de rotina.',
    ]);
    $vaccination = $pet->vaccinationRecords()->create([
        'vaccine_name' => 'Antirrábica',
        'applied_at' => '2026-10-10',
        'next_due_at' => '2027-10-10',
        'professional' => 'Dra. Ana',
        'notes' => 'Dose anual.',
    ]);
    $visit = $pet->veterinaryVisits()->create([
        'visited_at' => '2026-09-10',
        'clinic' => 'Clínica Pet',
        'professional' => 'Dr. João',
        'reason' => 'Consulta de rotina',
        'notes' => 'Orientações registradas pelo tutor.',
    ]);
    $medication = $pet->medicationRecords()->create([
        'medication_name' => 'Medicamento A',
        'instructions' => 'Conforme orientação profissional.',
        'started_at' => '2026-08-01',
        'ended_at' => '2026-08-05',
        'notes' => 'Tratamento registrado.',
    ]);
    $observation = $pet->healthObservations()->create([
        'title' => 'Apetite',
        'description' => 'Observação registrada pelo tutor.',
        'observed_at' => '2026-07-01',
    ]);

    expect($weight->pet->is($pet))->toBeTrue()
        ->and($vaccination->pet->is($pet))->toBeTrue()
        ->and($visit->pet->is($pet))->toBeTrue()
        ->and($medication->pet->is($pet))->toBeTrue()
        ->and($observation->pet->is($pet))->toBeTrue()
        ->and($pet->weightRecords()->count())->toBe(1)
        ->and($pet->vaccinationRecords()->count())->toBe(1)
        ->and($pet->veterinaryVisits()->count())->toBe(1)
        ->and($pet->medicationRecords()->count())->toBe(1)
        ->and($pet->healthObservations()->count())->toBe(1);

    $this->assertDatabaseHas('pet_vaccination_records', [
        'id' => $vaccination->id,
        'pet_id' => $pet->id,
        'vaccine_name' => 'Antirrábica',
    ]);
});

it('updates Pet.weight from the latest measurement and ignores older late-entered records', function () {
    $pet = createProgressPet(['weight' => null]);

    $first = $pet->weightRecords()->create([
        'weight' => '10.25',
        'measured_at' => '2026-11-01',
    ]);
    expect($pet->fresh()->weight)->toBe('10.25');

    $latest = $pet->weightRecords()->create([
        'weight' => '12.50',
        'measured_at' => '2026-11-10',
    ]);
    expect($pet->fresh()->weight)->toBe('12.50');

    $older = $pet->weightRecords()->create([
        'weight' => '9.75',
        'measured_at' => '2026-10-15',
    ]);
    expect($pet->fresh()->weight)->toBe('12.50');

    $sameDayNewer = $pet->weightRecords()->create([
        'weight' => '12.75',
        'measured_at' => '2026-11-10',
    ]);
    expect($pet->fresh()->weight)->toBe('12.75');

    $sameDayNewer->update(['measured_at' => '2026-10-30']);
    expect($pet->fresh()->weight)->toBe($latest->weight);

    $latest->delete();
    expect($pet->fresh()->weight)->toBe($first->weight);

    $first->delete();
    expect($pet->fresh()->weight)->toBe($sameDayNewer->weight);

    $sameDayNewer->delete();
    expect($pet->fresh()->weight)->toBe($older->weight);
    $older->delete();
    expect($pet->fresh()->weight)->toBeNull();
});

it('records profile weight changes as new measurements when a history exists', function () {
    CarbonImmutable::setTestNow('2026-12-10 12:00:00');
    $pet = createProgressPet(['weight' => '4.20']);
    $pet->weightRecords()->create([
        'weight' => '4.20',
        'measured_at' => '2026-12-09',
    ]);
    $this->actingAs($pet->user);

    $this->put(route('pets.update', $pet), [
        'name' => $pet->name,
        'species' => $pet->species,
        'weight' => '5.35',
    ])->assertRedirect(route('pets.show', $pet));

    $latest = $pet->weightRecords()
        ->orderByDesc('measured_at')
        ->orderByDesc('id')
        ->firstOrFail();

    expect($pet->weightRecords()->count())->toBe(2)
        ->and($latest->weight)->toBe('5.35')
        ->and($latest->measured_at->toDateString())->toBe('2026-12-10')
        ->and($pet->fresh()->weight)->toBe('5.35');
});

it('preserves the latest historical weight when the profile weight is cleared', function () {
    $pet = createProgressPet(['weight' => null]);
    $pet->weightRecords()->create([
        'weight' => '6.10',
        'measured_at' => '2026-12-01',
    ]);
    $this->actingAs($pet->user);

    $this->put(route('pets.update', $pet), [
        'name' => $pet->name,
        'species' => $pet->species,
        'weight' => null,
    ])->assertRedirect(route('pets.show', $pet));

    expect($pet->weightRecords()->count())->toBe(1)
        ->and($pet->fresh()->weight)->toBe('6.10');
});

it('preserves a legacy profile weight until the first history entry and synchronizes archived pets', function () {
    $pet = createProgressPet(['weight' => '4.20']);

    expect($pet->fresh()->weight)->toBe('4.20');

    $pet->delete();
    $pet->weightRecords()->create([
        'weight' => '5.10',
        'measured_at' => '2026-11-01',
    ]);

    expect(Pet::withTrashed()->findOrFail($pet->id)->weight)->toBe('5.10')
        ->and($pet->weightRecords()->count())->toBe(1);
});

it('cascades health records on physical pet deletion and keeps them after soft deletion', function () {
    $pet = createProgressPet();
    $weight = $pet->weightRecords()->create([
        'weight' => '8.00',
        'measured_at' => '2026-01-01',
    ]);
    $vaccination = $pet->vaccinationRecords()->create([
        'vaccine_name' => 'Antirrábica',
        'applied_at' => '2026-01-01',
    ]);
    $visit = $pet->veterinaryVisits()->create(['visited_at' => '2026-01-01']);
    $medication = $pet->medicationRecords()->create([
        'medication_name' => 'Medicamento B',
        'started_at' => '2026-01-01',
    ]);
    $observation = $pet->healthObservations()->create([
        'title' => 'Rotina',
        'description' => 'Registro.',
        'observed_at' => '2026-01-01',
    ]);

    $pet->delete();
    $archivedPet = Pet::withTrashed()->findOrFail($pet->id);

    expect($archivedPet->weightRecords()->count())->toBe(1)
        ->and($archivedPet->vaccinationRecords()->count())->toBe(1)
        ->and($archivedPet->veterinaryVisits()->count())->toBe(1)
        ->and($archivedPet->medicationRecords()->count())->toBe(1)
        ->and($archivedPet->healthObservations()->count())->toBe(1);

    $archivedPet->forceDelete();

    $this->assertDatabaseMissing('pet_weight_records', ['id' => $weight->id]);
    $this->assertDatabaseMissing('pet_vaccination_records', ['id' => $vaccination->id]);
    $this->assertDatabaseMissing('pet_veterinary_visits', ['id' => $visit->id]);
    $this->assertDatabaseMissing('pet_medication_records', ['id' => $medication->id]);
    $this->assertDatabaseMissing('pet_health_observations', ['id' => $observation->id]);
});

it('keeps health-record tables separate and without soft-delete columns', function () {
    foreach ([
        'pet_weight_records',
        'pet_vaccination_records',
        'pet_veterinary_visits',
        'pet_medication_records',
        'pet_health_observations',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue()
            ->and(Schema::hasColumn($table, 'pet_id'))->toBeTrue()
            ->and(Schema::hasColumn($table, 'created_at'))->toBeTrue()
            ->and(Schema::hasColumn($table, 'updated_at'))->toBeTrue()
            ->and(Schema::hasColumn($table, 'deleted_at'))->toBeFalse();
    }

    expect(class_exists(PetWeightRecord::class))->toBeTrue()
        ->and(class_exists(PetVaccinationRecord::class))->toBeTrue()
        ->and(class_exists(PetVeterinaryVisit::class))->toBeTrue()
        ->and(class_exists(PetMedicationRecord::class))->toBeTrue()
        ->and(class_exists(PetHealthObservation::class))->toBeTrue();
});
