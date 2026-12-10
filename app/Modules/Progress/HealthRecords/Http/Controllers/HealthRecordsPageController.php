<?php

namespace App\Modules\Progress\HealthRecords\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HealthRecordsPageController
{
    public function show(Request $request, string $pet): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $pet = $user->pets()->withTrashed()->findOrFail($pet);
        Gate::authorize('view', $pet);

        return Inertia::render('HealthRecords/Index', [
            'pet' => [
                'id' => $pet->getKey(),
                'name' => $pet->name,
                'archived' => $pet->trashed(),
            ],
        ]);
    }
}
