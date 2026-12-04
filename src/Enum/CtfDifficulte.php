<?php

namespace App\Enum;

enum CtfDifficulte: string
{
    case Facile = 'facile';
    case Moyenne = 'moyenne';
    case Difficile = 'difficile';

    public const SEUIL_FACILE = 100;
    public const SEUIL_MOYENNE = 200;

    /** La difficulté se déduit du total de points de la mission. */
    public static function fromPoints(int $points): self
    {
        return match (true) {
            $points <= self::SEUIL_FACILE => self::Facile,
            $points <= self::SEUIL_MOYENNE => self::Moyenne,
            default => self::Difficile,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
