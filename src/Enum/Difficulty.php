<?php

declare(strict_types=1);

namespace App\Enum;

enum Difficulty: string
{
    case Facile = 'facile';
    case Moyen = 'moyen';
    case Difficile = 'difficile';

    public function label(): string
    {
        return match ($this) {
            self::Facile => 'Facile',
            self::Moyen => 'Moyen',
            self::Difficile => 'Difficile',
        };
    }
}
