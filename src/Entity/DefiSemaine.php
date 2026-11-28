<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DefiSemaineRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DefiSemaineRepository::class)]
class DefiSemaine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Challenge $challenge = null;

    #[ORM\Column]
    private \DateTimeImmutable $debut;

    #[ORM\Column]
    private \DateTimeImmutable $fin;

    public function __construct()
    {
        $this->debut = new \DateTimeImmutable('today');
        $this->fin = new \DateTimeImmutable('+7 days');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChallenge(): ?Challenge
    {
        return $this->challenge;
    }

    public function setChallenge(?Challenge $challenge): void
    {
        $this->challenge = $challenge;
    }

    public function getDebut(): \DateTimeImmutable
    {
        return $this->debut;
    }

    public function setDebut(\DateTimeImmutable $debut): void
    {
        $this->debut = $debut;
    }

    public function getFin(): \DateTimeImmutable
    {
        return $this->fin;
    }

    public function setFin(\DateTimeImmutable $fin): void
    {
        $this->fin = $fin;
    }

    public function estActif(\DateTimeImmutable $at): bool
    {
        return $this->challenge !== null && $at >= $this->debut && $at <= $this->fin;
    }
}
