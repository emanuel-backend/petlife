<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;

class UpdateUserProfile
{
    /**
     * @param  array{name: string, email: string}  $attributes
     */
    public function execute(User $user, array $attributes): User
    {
        $user->fill([
            'name' => $attributes['name'],
            'email' => mb_strtolower($attributes['email']),
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }
}
