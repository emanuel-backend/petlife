<?php

namespace App\Modules\Pets\Actions;

use App\Models\Pet;
use App\Modules\Pets\Events\PetArchived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

class ArchivePet
{
    public function execute(Pet $pet): void
    {
        DB::transaction(function () use ($pet): void {
            $pet->delete();

            Event::dispatch(new PetArchived((int) $pet->getKey()));
        });
    }
}
