<?php

namespace App\Modules\Progress\PetDevelopment\Http\Controllers;

use App\Modules\Progress\PetDevelopment\Http\Requests\SavePetMilestoneRequest;
use App\Modules\Progress\PetDevelopment\Http\Resources\PetMilestoneResource;
use App\Modules\Progress\PetDevelopment\Models\PetMilestone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PetMilestoneController extends PetDevelopmentController
{
    public function index(Request $request, string $pet): AnonymousResourceCollection
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('viewAny', [PetMilestone::class, $pet]);

        return PetMilestoneResource::collection(
            $pet->milestones()->orderByDesc('occurred_at')->orderByDesc('id')->paginate(15),
        );
    }

    public function store(SavePetMilestoneRequest $request, string $pet): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        Gate::authorize('create', [PetMilestone::class, $pet]);

        $milestone = $pet->milestones()->create($request->validated());

        return (new PetMilestoneResource($milestone))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $pet, string $record): PetMilestoneResource
    {
        $pet = $this->ownedPet($request, $pet);
        $milestone = $pet->milestones()->findOrFail($record);
        Gate::authorize('view', $milestone);

        return new PetMilestoneResource($milestone);
    }

    public function update(
        SavePetMilestoneRequest $request,
        string $pet,
        string $record,
    ): PetMilestoneResource {
        $pet = $this->ownedPet($request, $pet);
        $milestone = $pet->milestones()->findOrFail($record);
        Gate::authorize('update', $milestone);
        $milestone->update($request->validated());

        return new PetMilestoneResource($milestone);
    }

    public function destroy(Request $request, string $pet, string $record): JsonResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $milestone = $pet->milestones()->findOrFail($record);
        Gate::authorize('delete', $milestone);
        $milestone->delete();

        return response()->json([], 204);
    }
}
