<?php

declare(strict_types=1);

namespace App\Model;

final readonly class TeamRanking
{
    public function __construct(
        public int $rank,
        public string $name,
        public int $points,
        public int $members,
        public int $solves,
    ) {
    }
}
