<?php

namespace App\Modules\Progress\HealthRecords\Http\Controllers;

use App\Modules\Progress\HealthRecords\Http\Requests\SavePetMedicationRecordRequest;
use App\Modules\Progress\HealthRecords\Http\Resources\PetMedicationRecordResource;
use App\Modules\Progress\HealthRecords\Models\PetMedicationRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PetMedicationRecordController extends HealthRecordController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetMedicationRecord::class, $pet]);

        return PetMedicationRecordResource::collection(
            $pet->medicationRecords()->orderByDesc('started_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetMedicationRecordRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('create', [PetMedicationRecord::class, $pet]);

        $record = $pet->medicationRecords()->create($request->validated());

        return (new PetMedicationRecordResource($record))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetMedicationRecordResource
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->medicationRecords()->findOrFail($record);
        Gate::authorize('view', $record);

        return new PetMedicationRecordResource($record);
    }

    public function update(
        SavePetMedicationRecordRequest $request,
        string $pet,
        string $record,
    ): PetMedicationRecordResource {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->medicationRecords()->findOrFail($record);
        Gate::authorize('update', $record);
        $record->update($request->validated());

        return new PetMedicationRecordResource($record);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->medicationRecords()->findOrFail($record);
        Gate::authorize('delete', $record);
        $record->delete();

        return response()->json([], 204);
    }
}
