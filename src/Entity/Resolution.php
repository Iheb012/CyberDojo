<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ResolutionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ResolutionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_resolution_user_challenge', columns: ['utilisateur_id', 'challenge_id'])]
class Resolution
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
    private int $pointsAttribues;

    #[ORM\Column]
    private \DateTimeImmutable $resolueLe;

    public function __construct(User $utilisateur, Challenge $challenge, int $pointsAttribues)
    {
        $this->utilisateur = $utilisateur;
        $this->challenge = $challenge;
        $this->pointsAttribues = $pointsAttribues;
        $this->resolueLe = new \DateTimeImmutable();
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

    public function getPointsAttribues(): int
    {
        return $this->pointsAttribues;
    }

    public function getResolueLe(): \DateTimeImmutable
    {
        return $this->resolueLe;
    }
}
