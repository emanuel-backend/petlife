<?php

namespace App\Modules\Pets\Actions;

use App\Models\Pet;

class RestorePet
{
    public function execute(Pet $pet): void
    {
        $pet->restore();
    }
}
