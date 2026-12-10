<?php

namespace App\Modules\Pets\Events;

final readonly class PetArchived
{
    public function __construct(public int $petId) {}
}
