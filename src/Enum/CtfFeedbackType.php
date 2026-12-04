<?php

namespace App\Enum;

enum CtfFeedbackType: string
{
    case Avis = 'avis';
    case Idee = 'idee';
    case Bug = 'bug';

    public function label(): string
    {
        return match ($this) {
            self::Avis => 'Avis',
            self::Idee => 'Idée',
            self::Bug => 'Bug',
        };
    }
}
