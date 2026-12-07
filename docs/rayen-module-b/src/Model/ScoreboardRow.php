<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\User;

final readonly class ScoreboardRow
{
    public function __construct(
        public int $rank,
        public User $user,
        public int $points,
        public int $solves,
        public BeltState $belt,
        public bool $firstBlood,
    ) {
    }
}
