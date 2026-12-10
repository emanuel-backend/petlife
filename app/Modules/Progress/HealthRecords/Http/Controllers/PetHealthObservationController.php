<?php

namespace App\Modules\Progress\HealthRecords\Http\Controllers;

use App\Modules\Progress\HealthRecords\Http\Requests\SavePetHealthObservationRequest;
use App\Modules\Progress\HealthRecords\Http\Resources\PetHealthObservationResource;
use App\Modules\Progress\HealthRecords\Models\PetHealthObservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PetHealthObservationController extends HealthRecordController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetHealthObservation::class, $pet]);

        return PetHealthObservationResource::collection(
            $pet->healthObservations()->orderByDesc('observed_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetHealthObservationRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('create', [PetHealthObservation::class, $pet]);

        $record = $pet->healthObservations()->create($request->validated());

        return (new PetHealthObservationResource($record))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetHealthObservationResource
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->healthObservations()->findOrFail($record);
        Gate::authorize('view', $record);

        return new PetHealthObservationResource($record);
    }

    public function update(
        SavePetHealthObservationRequest $request,
        string $pet,
        string $record,
    ): PetHealthObservationResource {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->healthObservations()->findOrFail($record);
        Gate::authorize('update', $record);
        $record->update($request->validated());

        return new PetHealthObservationResource($record);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->healthObservations()->findOrFail($record);
        Gate::authorize('delete', $record);
        $record->delete();

        return response()->json([], 204);
    }
}
