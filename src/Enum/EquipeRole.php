<?php

namespace App\Enum;

enum EquipeRole: string
{
    case Capitaine = 'capitaine';
    case Membre = 'membre';

    public function label(): string
    {
        return match ($this) {
            self::Capitaine => 'Captain',
            self::Membre => 'Member',
        };
    }
}
