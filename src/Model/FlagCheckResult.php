<?php

declare(strict_types=1);

namespace App\Model;

final readonly class FlagCheckResult
{
    public const INCORRECT = 'incorrect';
    public const SOLVED = 'solved';
    public const ALREADY = 'already';
    public const INACTIVE = 'inactive';

    /**
     * @param list<string> $badges
     */
    public function __construct(
        public string $status,
        public int $pointsAwarded = 0,
        public bool $firstBlood = false,
        public array $badges = [],
    ) {
    }

    public function isCorrect(): bool
    {
        return $this->status === self::SOLVED || $this->status === self::ALREADY;
    }
}
