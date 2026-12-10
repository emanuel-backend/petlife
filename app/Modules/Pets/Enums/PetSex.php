<?php

namespace App\Modules\Pets\Enums;

enum PetSex: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Macho',
            self::Female => 'Fêmea',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $sex): array => ['value' => $sex->value, 'label' => $sex->label()],
            self::cases(),
        );
    }
}
