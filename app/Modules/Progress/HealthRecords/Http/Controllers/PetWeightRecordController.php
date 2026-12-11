<?php

namespace App\Modules\Progress\HealthRecords\Http\Controllers;

use App\Models\Pet;
use App\Modules\Progress\HealthRecords\Http\Requests\SavePetWeightRecordRequest;
use App\Modules\Progress\HealthRecords\Http\Resources\PetWeightRecordResource;
use App\Modules\Progress\HealthRecords\Models\PetWeightRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PetWeightRecordController extends HealthRecordController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetWeightRecord::class, $pet]);

        return PetWeightRecordResource::collection(
            $pet->weightRecords()->orderByDesc('measured_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetWeightRecordRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);

        $record = DB::transaction(function () use ($pet, $request): PetWeightRecord {
            $lockedPet = Pet::withTrashed()->lockForUpdate()->findOrFail($pet->getKey());
            Gate::authorize('create', [PetWeightRecord::class, $lockedPet]);

            return $lockedPet->weightRecords()->create($request->validated());
        });

        return (new PetWeightRecordResource($record))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetWeightRecordResource
    {
        $pet = $this->ownedPet($request, $pet);
        $record = $pet->weightRecords()->findOrFail($record);
        Gate::authorize('view', $record);

        return new PetWeightRecordResource($record);
    }

    public function update(
        SavePetWeightRecordRequest $request,
        string $pet,
        string $record,
    ): PetWeightRecordResource {
        $pet = $this->ownedPet($request, $pet);

        $record = DB::transaction(function () use ($pet, $record, $request): PetWeightRecord {
            $lockedPet = Pet::withTrashed()->lockForUpdate()->findOrFail($pet->getKey());
            $record = $lockedPet->weightRecords()->findOrFail($record);
            Gate::authorize('update', $record);
            $record->update($request->validated());

            return $record;
        });

        return new PetWeightRecordResource($record);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);

        DB::transaction(function () use ($pet, $record): void {
            $lockedPet = Pet::withTrashed()->lockForUpdate()->findOrFail($pet->getKey());
            $record = $lockedPet->weightRecords()->findOrFail($record);
            Gate::authorize('delete', $record);
            $record->delete();
        });

        return response()->json([], 204);
    }
}
