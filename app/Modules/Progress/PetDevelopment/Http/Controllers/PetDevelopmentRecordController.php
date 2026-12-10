<?php

namespace App\Modules\Progress\PetDevelopment\Http\Controllers;

use App\Modules\Progress\PetDevelopment\Http\Requests\SavePetDevelopmentRecordRequest;
use App\Modules\Progress\PetDevelopment\Http\Resources\PetDevelopmentRecordResource;
use App\Modules\Progress\PetDevelopment\Models\PetDevelopmentRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PetDevelopmentRecordController extends PetDevelopmentController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetDevelopmentRecord::class, $pet]);

        return PetDevelopmentRecordResource::collection(
            $pet->developmentRecords()->orderByDesc('observed_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetDevelopmentRecordRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('create', [PetDevelopmentRecord::class, $pet]);

        $record = $pet->developmentRecords()->create($request->validated());

        return (new PetDevelopmentRecordResource($record))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetDevelopmentRecordResource
    {
        $pet = $this->ownedPet($request, $pet);
        $developmentRecord = $pet->developmentRecords()->findOrFail($record);
        Gate::authorize('view', $developmentRecord);

        return new PetDevelopmentRecordResource($developmentRecord);
    }

    public function update(
        SavePetDevelopmentRecordRequest $request,
        string $pet,
        string $record,
    ): PetDevelopmentRecordResource {
        $pet = $this->ownedPet($request, $pet);
        $developmentRecord = $pet->developmentRecords()->findOrFail($record);
        Gate::authorize('update', $developmentRecord);
        $developmentRecord->update($request->validated());

        return new PetDevelopmentRecordResource($developmentRecord);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $developmentRecord = $pet->developmentRecords()->findOrFail($record);
        Gate::authorize('delete', $developmentRecord);
        $developmentRecord->delete();

        return response()->json([], 204);
    }
}
