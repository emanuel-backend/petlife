<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\UpdateUserProfile;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController
{
    public function edit(): Response
    {
        return Inertia::render('Profile/Edit', [
            'user' => request()->user()->only('name', 'email', 'email_verified_at'),
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        UpdateUserProfile $updateUserProfile,
    ): RedirectResponse {
        $updateUserProfile->execute($request->user(), $request->validated());

        return to_route('profile.edit')->with('status', 'profile-updated');
    }
}
