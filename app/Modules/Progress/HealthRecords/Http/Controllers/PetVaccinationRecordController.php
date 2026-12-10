<?php

namespace App\Modules\Progress\HealthRecords\Http\Controllers;

use App\Modules\Progress\HealthRecords\Http\Requests\SavePetVaccinationRecordRequest;
use App\Modules\Progress\HealthRecords\Http\Resources\PetVaccinationRecordResource;
use App\Modules\Progress\HealthRecords\Models\PetVaccinationRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PetVaccinationRecordController extends HealthRecordController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetVaccinationRecord::class, $pet]);

        return PetVaccinationRecordResource::collection(
            $pet->vaccinationRecords()->orderByDesc('applied_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetVaccinationRecordRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('create', [PetVaccinationRecord::class, $pet]);

        $record = $pet->vaccinationRecords()->create($request->validated());

        return (new PetVaccinationRecordResource($record))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetVaccinationRecordResource
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->vaccinationRecords()->findOrFail($record);
        Gate::authorize('view', $record);

        return new PetVaccinationRecordResource($record);
    }

    public function update(
        SavePetVaccinationRecordRequest $request,
        string $pet,
        string $record,
    ): PetVaccinationRecordResource {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->vaccinationRecords()->findOrFail($record);
        Gate::authorize('update', $record);
        $record->update($request->validated());

        return new PetVaccinationRecordResource($record);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->vaccinationRecords()->findOrFail($record);
        Gate::authorize('delete', $record);
        $record->delete();

        return response()->json([], 204);
    }
}
