<?php

namespace App\Enum;

/** Catégories de défis proposées dans l'écran « Création des défis ». */
enum CtfCategorie: string
{
    case Web = 'web';
    case Crypto = 'crypto';
    case Reseau = 'reseau';
    case Systeme = 'systeme';

    public function label(): string
    {
        return match ($this) {
            self::Web => 'Web',
            self::Crypto => 'Crypto',
            self::Reseau => 'Réseau',
            self::Systeme => 'Système',
        };
    }

    /** Barème fixe : le créateur ne choisit pas librement les points. */
    public function points(): int
    {
        return match ($this) {
            self::Web => 50,
            self::Reseau => 75,
            self::Crypto => 100,
            self::Systeme => 150,
        };
    }
}
