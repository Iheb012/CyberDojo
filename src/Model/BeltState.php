<?php

declare(strict_types=1);

namespace App\Model;

final readonly class BeltState
{
    public function __construct(
        public string $name,
        public string $color,
        public int $min,
        public ?string $nextName,
        public ?int $nextMin,
        public int $progress,
        public int $remaining,
    ) {
    }

    public function isMax(): bool
    {
        return $this->nextMin === null;
    }
}
