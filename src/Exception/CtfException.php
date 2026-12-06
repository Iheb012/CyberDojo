<?php

namespace App\Exception;

/** Règle métier violée ; le message est destiné à être affiché à l'utilisateur. */
final class CtfException extends \DomainException
{
    public function __construct(string $message, private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}
