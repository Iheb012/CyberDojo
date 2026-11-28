<?php

namespace App\Enum;

enum StatutInvitation: string
{
    case EnAttente = 'en_attente';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';
    case Annulee = 'annulee';
    case Expiree = 'expiree';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Acceptee => 'Acceptée',
            self::Refusee => 'Refusée',
            self::Annulee => 'Révoquée',
            self::Expiree => 'Expirée',
        };
    }
}
