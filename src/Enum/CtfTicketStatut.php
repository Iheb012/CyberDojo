<?php

namespace App\Enum;

enum CtfTicketStatut: string
{
    case Ouvert = 'ouvert';
    case Traite = 'traite';
    case Rejete = 'rejete';

    public function label(): string
    {
        return match ($this) {
            self::Ouvert => 'OUVERT',
            self::Traite => 'TRAITÉ',
            self::Rejete => 'REJETÉ',
        };
    }
}
