<?php

namespace App\Modules\Progress\PetDevelopment\Policies;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class PetDevelopmentPolicy
{
    public function viewAny(User $user, Pet $pet): bool
    {
        return $user->is($pet->user);
    }

    public function create(User $user, Pet $pet): bool
    {
        return $user->is($pet->user) && ! $pet->trashed();
    }

    public function view(User $user, Model $record): bool
    {
        return $this->belongsToUser($user, $record, withTrashed: true);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->belongsToUser($user, $record, withTrashed: false);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->belongsToUser($user, $record, withTrashed: false);
    }

    private function belongsToUser(User $user, Model $record, bool $withTrashed): bool
    {
        $pets = $withTrashed ? Pet::withTrashed() : Pet::query();

        return $pets
            ->whereKey($record->getAttribute('pet_id'))
            ->where('user_id', $user->getAuthIdentifier())
            ->exists();
    }
}
