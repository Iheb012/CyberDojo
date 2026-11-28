<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InsufficientPointsException;
use App\Repository\ProgressionJoueurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProgressionJoueurRepository::class)]
class ProgressionJoueur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $utilisateur;

    #[ORM\Column]
    private int $points = 0;

    #[ORM\Column]
    private \DateTimeImmutable $modifieLe;

    public function __construct(User $utilisateur)
    {
        $this->utilisateur = $utilisateur;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): User
    {
        return $this->utilisateur;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function addPoints(int $points): void
    {
        if ($points < 0) {
            throw new \InvalidArgumentException('Utilisez debiter() pour retirer des points.');
        }

        $this->points += $points;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function debiter(int $cout): void
    {
        if ($cout < 0 || $this->points < $cout) {
            throw new InsufficientPointsException('Solde insuffisant pour cette opération.');
        }

        $this->points -= $cout;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function retirerJusquaZero(int $points): void
    {
        if ($points < 0) {
            throw new \InvalidArgumentException('Le retrait doit être positif.');
        }

        $this->points = max(0, $this->points - $points);
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function getModifieLe(): \DateTimeImmutable
    {
        return $this->modifieLe;
    }
}
