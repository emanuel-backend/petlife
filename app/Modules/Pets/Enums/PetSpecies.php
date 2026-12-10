<?php

namespace App\Modules\Pets\Enums;

enum PetSpecies: string
{
    case Dog = 'dog';
    case Cat = 'cat';
    case Bird = 'bird';
    case Fish = 'fish';
    case Reptile = 'reptile';
    case SmallMammal = 'small_mammal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Dog => 'Cachorro',
            self::Cat => 'Gato',
            self::Bird => 'Ave',
            self::Fish => 'Peixe',
            self::Reptile => 'Réptil',
            self::SmallMammal => 'Pequeno mamífero',
            self::Other => 'Outro',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $species): array => ['value' => $species->value, 'label' => $species->label()],
            self::cases(),
        );
    }
}
