<?php

namespace App\Service;

final class FlagChecker
{
    /** Les flags sont stockés hachés, jamais en clair. */
    public function hash(string $flag): string
    {
        return password_hash($flag, \PASSWORD_DEFAULT);
    }

    /** Compare un flag saisi à un hash stocké. */
    public function matches(string $flagHash, string $submitted): bool
    {
        return password_verify(trim($submitted), $flagHash);
    }
}
