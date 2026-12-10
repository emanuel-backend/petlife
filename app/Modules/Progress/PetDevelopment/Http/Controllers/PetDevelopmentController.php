<?php

namespace App\Modules\Progress\PetDevelopment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;

abstract class PetDevelopmentController extends Controller
{
    protected function ownedPet(Request $request, string $petId): Pet
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user->pets()->withTrashed()->findOrFail($petId);
    }
}
