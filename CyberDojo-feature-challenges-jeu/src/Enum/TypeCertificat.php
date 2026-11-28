<?php

namespace App\Enum;

enum TypeCertificat: string
{
    case Cours = 'cours';
    case Ctf = 'ctf';

    public function libelle(): string
    {
        return match ($this) {
            self::Cours => 'Certificat de cours',
            self::Ctf => 'Certificat CTF',
        };
    }
}
