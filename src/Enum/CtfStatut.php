<?php

namespace App\Enum;

/** Statut d'un joueur sur une mission (badge « DISPONIBLE / EN COURS / TERMINÉ »). */
enum CtfStatut: string
{
    case Disponible = 'disponible';
    case EnCours = 'en_cours';
    case Termine = 'termine';

    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'DISPONIBLE',
            self::EnCours => 'EN COURS',
            self::Termine => 'TERMINÉ',
        };
    }
}
