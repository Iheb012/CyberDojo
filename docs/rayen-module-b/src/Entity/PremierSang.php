<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PremierSangRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PremierSangRepository::class)]
class PremierSang
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Challenge $challenge;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $utilisateur;

    #[ORM\Column]
    private \DateTimeImmutable $obtenuLe;

    public function __construct(User $utilisateur, Challenge $challenge)
    {
        $this->utilisateur = $utilisateur;
        $this->challenge = $challenge;
        $this->obtenuLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChallenge(): Challenge
    {
        return $this->challenge;
    }

    public function getUtilisateur(): User
    {
        return $this->utilisateur;
    }

    public function getObtenuLe(): \DateTimeImmutable
    {
        return $this->obtenuLe;
    }
}
