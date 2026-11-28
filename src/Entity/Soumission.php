<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SoumissionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SoumissionRepository::class)]
#[ORM\Index(name: 'idx_soumission_user_challenge', columns: ['utilisateur_id', 'challenge_id'])]
class Soumission
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $utilisateur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Challenge $challenge;

    #[ORM\Column]
    private bool $correcte = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $flagIncorrect = null;

    #[ORM\Column]
    private int $pointsAttribues = 0;

    #[ORM\Column]
    private bool $annulee = false;

    #[ORM\Column]
    private \DateTimeImmutable $creeeLe;

    private function __construct(User $utilisateur, Challenge $challenge, bool $correcte)
    {
        $this->utilisateur = $utilisateur;
        $this->challenge = $challenge;
        $this->correcte = $correcte;
        $this->creeeLe = new \DateTimeImmutable();
    }

    public static function incorrecte(User $utilisateur, Challenge $challenge, string $flag): self
    {
        $soumission = new self($utilisateur, $challenge, false);
        $soumission->flagIncorrect = mb_substr($flag, 0, 100);

        return $soumission;
    }

    public static function correcte(User $utilisateur, Challenge $challenge, int $points): self
    {
        $soumission = new self($utilisateur, $challenge, true);
        $soumission->pointsAttribues = $points;

        return $soumission;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): User
    {
        return $this->utilisateur;
    }

    public function getChallenge(): Challenge
    {
        return $this->challenge;
    }

    public function isCorrecte(): bool
    {
        return $this->correcte;
    }

    public function getFlagIncorrect(): ?string
    {
        return $this->flagIncorrect;
    }

    public function getPointsAttribues(): int
    {
        return $this->pointsAttribues;
    }

    public function isAnnulee(): bool
    {
        return $this->annulee;
    }

    public function annuler(): void
    {
        $this->annulee = true;
        $this->pointsAttribues = 0;
    }

    public function getCreeeLe(): \DateTimeImmutable
    {
        return $this->creeeLe;
    }
}
