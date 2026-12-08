<?php

namespace App\Enums;

enum EggGrade: string
{
    case A = 'a';
    case B = 'b';
    case C = 'c';
    case Pecah = 'pecah';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Grade A',
            self::B => 'Grade B',
            self::C => 'Grade C',
            self::Pecah => 'Pecah/rusak',
        };
    }

    /** Kolom jumlah grade ini pada tabel egg_productions. */
    public function productionColumn(): string
    {
        return match ($this) {
            self::A => 'grade_a',
            self::B => 'grade_b',
            self::C => 'grade_c',
            self::Pecah => 'cracked',
        };
    }

    /** @return array<int, array{value:string,label:string}> */
    public static function options(): array
    {
        return array_map(fn (self $g): array => ['value' => $g->value, 'label' => $g->label()], self::cases());
    }
}
