<?php

namespace App\Modules\Pets\Events;

final readonly class PetProfileWeightChanged
{
    public function __construct(
        public int $petId,
        public ?string $weight,
    ) {}
}
