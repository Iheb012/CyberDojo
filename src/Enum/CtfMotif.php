<?php

namespace App\Enum;

/** Motif d'un signalement de joueur. */
enum CtfMotif: string
{
    case Triche = 'triche';
    case PartageFlags = 'partage_flags';
    case Comportement = 'comportement';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Triche => 'Triche',
            self::PartageFlags => 'Partage de flags',
            self::Comportement => 'Comportement abusif',
            self::Autre => 'Autre',
        };
    }
}
