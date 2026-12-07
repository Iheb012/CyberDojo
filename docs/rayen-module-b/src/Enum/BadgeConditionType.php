<?php

declare(strict_types=1);

namespace App\Enum;

enum BadgeConditionType: string
{
    case Points = 'points';
    case FirstBlood = 'first_blood';

    public function label(): string
    {
        return match ($this) {
            self::Points => 'Seuil de points',
            self::FirstBlood => 'Premier sang',
        };
    }
}
