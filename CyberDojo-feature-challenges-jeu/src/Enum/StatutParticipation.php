<?php

namespace App\Enum;

enum StatutParticipation: string
{
    case EnCours = 'en_cours';
    case Terminee = 'terminee';
    case Abandonnee = 'abandonnee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnCours => 'En cours',
            self::Terminee => 'Terminée',
            self::Abandonnee => 'Abandonnée',
        };
    }
}
