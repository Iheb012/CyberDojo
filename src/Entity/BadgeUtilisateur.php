<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BadgeUtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BadgeUtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_badge_user', columns: ['utilisateur_id', 'badge_id'])]
class BadgeUtilisateur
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
    private Badge $badge;

    #[ORM\Column]
    private \DateTimeImmutable $obtenuLe;

    public function __construct(User $utilisateur, Badge $badge)
    {
        $this->utilisateur = $utilisateur;
        $this->badge = $badge;
        $this->obtenuLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): User
    {
        return $this->utilisateur;
    }

    public function getBadge(): Badge
    {
        return $this->badge;
    }

    public function getObtenuLe(): \DateTimeImmutable
    {
        return $this->obtenuLe;
    }
}
