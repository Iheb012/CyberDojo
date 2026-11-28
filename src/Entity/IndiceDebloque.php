<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\IndiceDebloqueRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: IndiceDebloqueRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_indice_user_challenge', columns: ['utilisateur_id', 'challenge_id'])]
class IndiceDebloque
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
    private int $pointsDepenses;

    #[ORM\Column]
    private \DateTimeImmutable $debloqueLe;

    public function __construct(User $utilisateur, Challenge $challenge, int $pointsDepenses)
    {
        $this->utilisateur = $utilisateur;
        $this->challenge = $challenge;
        $this->pointsDepenses = $pointsDepenses;
        $this->debloqueLe = new \DateTimeImmutable();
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

    public function getPointsDepenses(): int
    {
        return $this->pointsDepenses;
    }

    public function getDebloqueLe(): \DateTimeImmutable
    {
        return $this->debloqueLe;
    }
}
