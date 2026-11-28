<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Une soumission correcte unique par (User, Challenge) : les points ne sont attribués qu'une fois. */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'UNIQ_SOUMISSION_USER_CHALLENGE', fields: ['user', 'challenge'])]
class Soumission
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'soumissions')]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Challenge::class)]
    #[ORM\JoinColumn(name: 'challenge_id', nullable: false, onDelete: 'CASCADE')]
    private ?Challenge $challenge = null;

    #[ORM\Column(length: 255)]
    private string $flagSoumis = '';

    #[ORM\Column]
    private bool $correct = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getChallenge(): ?Challenge
    {
        return $this->challenge;
    }

    public function setChallenge(?Challenge $challenge): static
    {
        $this->challenge = $challenge;

        return $this;
    }

    public function getFlagSoumis(): string
    {
        return $this->flagSoumis;
    }

    public function setFlagSoumis(string $flagSoumis): static
    {
        $this->flagSoumis = $flagSoumis;

        return $this;
    }

    public function isCorrect(): bool
    {
        return $this->correct;
    }

    public function setCorrect(bool $correct): static
    {
        $this->correct = $correct;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
