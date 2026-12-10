<?php

namespace App\Modules\Pets\Actions;

use App\Models\Pet;

class ArchivePet
{
    public function execute(Pet $pet): void
    {
        $pet->delete();
    }
}
